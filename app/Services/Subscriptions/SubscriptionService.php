<?php

namespace App\Services\Subscriptions;

use App\Enums\PackageType;
use App\Exceptions\BusinessRuleException;
use App\Models\Meal;
use App\Models\MealPackage;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Models\User;
use App\Services\Ordering\OrderService;
use App\Services\Ordering\PlateResolver;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionService
{
    public const TIME_SLOTS = ['lunch', 'dinner'];

    public function __construct(
        private readonly PlateResolver $resolver,
        private readonly DailyMenuService $dailyMenu,
        private readonly OrderService $orders,
    ) {}

    /**
     * Lays out the package's meals over the chosen weekdays from the start date.
     *
     * @param  list<int>  $weekdays  ISO weekdays 1 (Mon) … 7 (Sun)
     * @param  list<string>  $slots  'lunch' and/or 'dinner'
     * @return list<array{date: string, time_slot: string}>
     */
    public function planDates(MealPackage $package, CarbonInterface $start, array $weekdays, array $slots): array
    {
        $weekdays = array_values(array_unique(array_filter(array_map('intval', $weekdays), fn ($d) => $d >= 1 && $d <= 7)));
        $slots = array_values(array_intersect(self::TIME_SLOTS, $slots));
        if (! $weekdays || ! $slots) {
            throw new BusinessRuleException('Choose at least one delivery day and one meal time.');
        }
        $plan = [];
        $end = $start->copy()->addDays($package->duration_days - 1);
        for ($d = $start->copy(); $d->lte($end) && count($plan) < $package->meals_count; $d->addDay()) {
            if (in_array($d->isoWeekday(), $weekdays, true)) {
                foreach ($slots as $slot) {
                    if (count($plan) < $package->meals_count) {
                        $plan[] = ['date' => $d->toDateString(), 'time_slot' => $slot];
                    }
                }
            }
        }
        if (count($plan) < $package->meals_count) {
            throw new BusinessRuleException("These days don't fit {$package->meals_count} meals into {$package->duration_days} days. Add more delivery days or a second meal per day.");
        }

        return $plan;
    }

    /**
     * @param  array{start_date:string,weekdays:list<int>,time_slots:list<string>,delivery_address:string,delivery_lat:?float,delivery_lng:?float,delivery_instructions:?string,phone:string,payment_method:string}  $data
     */
    public function purchase(User $user, MealPackage $package, array $data): Subscription
    {
        if (! $package->is_active) {
            throw new BusinessRuleException('This package is not available right now.');
        }
        $start = Carbon::parse($data['start_date'])->startOfDay();
        if ($start->lte(today())) {
            throw new BusinessRuleException('Subscriptions start tomorrow at the earliest.');
        }
        $plan = $this->planDates($package, $start, $data['weekdays'], $data['time_slots']);

        return DB::transaction(function () use ($user, $package, $data, $start, $plan) {
            $sub = Subscription::create([
                'user_id' => $user->id,
                'meal_package_id' => $package->id,
                'status' => 'active',
                'meals_total' => $package->meals_count,
                'price_cents' => $package->price_cents,
                'starts_on' => $start,
                'ends_on' => Carbon::parse(end($plan)['date']),
                'delivery_address' => $data['delivery_address'],
                'delivery_lat' => $data['delivery_lat'] ?? null,
                'delivery_lng' => $data['delivery_lng'] ?? null,
                'delivery_instructions' => $data['delivery_instructions'] ?? null,
                'phone' => $data['phone'],
            ]);
            foreach ($plan as $p) {
                $slot = $sub->meals()->create(['delivery_date' => $p['date'], 'time_slot' => $p['time_slot'], 'status' => 'scheduled']);
                // Standard plan: pre-select the first of the day's three options.
                if ($package->type === PackageType::Standard) {
                    $first = $this->dailyMenu->optionsFor(Carbon::parse($p['date']))->first();
                    if ($first) {
                        $this->writeSlot($slot, $first->recipe(), $first);
                    }
                }
            }
            Payment::create([
                'subscription_id' => $sub->id,
                'method' => in_array($data['payment_method'] ?? '', ['cash_on_delivery', 'bank_transfer'], true) ? $data['payment_method'] : 'cash_on_delivery',
                'amount_cents' => $package->price_cents,
                'currency' => \App\Models\Setting::get('currency', 'MAD'),
                'status' => 'pending',
            ]);

            return $sub->load('meals', 'package');
        });
    }

    /**
     * Choose / customize the meal for one slot, following the package rules:
     *  - standard:  one of that day's 3 options, as-is
     *  - customize: a menu meal, ingredients and grams may be adjusted
     *  - athlete:   any combination of ingredients
     */
    public function setSlot(SubscriptionMeal $slot, User $user, array $recipe, ?int $mealId = null, ?string $name = null): SubscriptionMeal
    {
        $sub = $slot->subscription;
        if ($sub->user_id !== $user->id && ! $user->isAdmin()) {
            throw new BusinessRuleException('This subscription is not yours.');
        }
        if (! $sub->isActive() || ! $slot->isEditable()) {
            throw new BusinessRuleException('This meal can no longer be changed (changes close the day before delivery).');
        }

        $meal = $mealId ? Meal::query()->with('ingredients')->find($mealId) : null;
        switch ($sub->package->type) {
            case PackageType::Standard:
                $options = $this->dailyMenu->optionsFor($slot->delivery_date);
                if (! $meal || ! $options->contains('id', $meal->id)) {
                    throw new BusinessRuleException('Pick one of the three meals offered for that day.');
                }
                $recipe = $meal->recipe();
                break;
            case PackageType::Customize:
                if (! $meal || ! $meal->is_active) {
                    throw new BusinessRuleException('Start from a meal on the menu, then customize it.');
                }
                break;
            case PackageType::Athlete:
                break;
        }

        $this->writeSlot($slot, $recipe, $meal, $name);

        return $slot->fresh('ingredientLines.ingredient');
    }

    /** Copy one slot's meal into every still-empty editable slot. Returns how many were filled. */
    public function fillEmptyFrom(SubscriptionMeal $source, User $user): int
    {
        $filled = 0;
        $empty = $source->subscription->meals()->where('status', 'scheduled')->whereNull('name')
            ->whereDate('delivery_date', '>', today()->toDateString())->get();
        foreach ($empty as $slot) {
            try {
                $this->setSlot($slot, $user, $source->recipe(), $source->meal_id, $source->name);
                $filled++;
            } catch (BusinessRuleException) {
                // e.g. standard plan where that meal isn't offered that day
            }
        }

        return $filled;
    }

    public function cancel(Subscription $sub, User $by): void
    {
        DB::transaction(function () use ($sub) {
            $sub->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $sub->meals()->where('status', 'scheduled')->update(['status' => 'skipped']);
        });
    }

    /**
     * Turn the day's scheduled meals into kitchen orders (one order per
     * subscription and time slot). Empty slots get an automatic choice.
     *
     * @return array{created:int, failed: list<string>}
     */
    public function generateOrders(CarbonInterface $date): array
    {
        $created = 0;
        $failed = [];
        $groups = SubscriptionMeal::query()
            ->with(['subscription.user', 'subscription.package', 'ingredientLines'])
            ->whereDate('delivery_date', $date->toDateString())
            ->where('status', 'scheduled')
            ->whereHas('subscription', fn ($q) => $q->where('status', 'active'))
            ->get()
            ->groupBy(fn ($m) => $m->subscription_id.'|'.$m->time_slot);

        foreach ($groups as $slots) {
            $sub = $slots->first()->subscription;
            try {
                foreach ($slots as $slot) {
                    if (! $slot->name || $slot->ingredientLines->isEmpty()) {
                        $this->autoFill($slot, $date);
                    }
                }
                $slots = $slots->map->fresh('ingredientLines');
                $plates = $slots->map(fn ($s) => [
                    'meal_id' => $s->meal_id, 'name' => $s->name, 'quantity' => 1, 'ingredients' => $s->recipe(), 'notes' => null,
                ])->values()->all();
                [$order] = $this->orders->place($plates, [
                    'customer_name' => $sub->user->name,
                    'customer_phone' => $sub->phone,
                    'customer_email' => $sub->user->email,
                    'delivery_address' => $sub->delivery_address,
                    'delivery_lat' => $sub->delivery_lat,
                    'delivery_lng' => $sub->delivery_lng,
                    'delivery_instructions' => $sub->delivery_instructions,
                    'notes' => "{$sub->package->name} · ".ucfirst($slots->first()->time_slot),
                ], $sub->user, ['type' => 'subscription', 'prepaid' => true, 'subscription_id' => $sub->id, 'time_slot' => $slots->first()->time_slot]);
                SubscriptionMeal::query()->whereIn('id', $slots->pluck('id'))->update(['status' => 'ordered', 'order_id' => $order->id]);
                $created++;
            } catch (\Throwable $e) {
                $failed[] = "Subscription #{$sub->id}: {$e->getMessage()}";
                Log::warning('Subscription order generation failed', ['subscription' => $sub->id, 'error' => $e->getMessage()]);
            }
        }

        return ['created' => $created, 'failed' => $failed];
    }

    public function refreshCompletion(Subscription $sub): void
    {
        if ($sub->status === 'active' && $sub->remainingMeals() === 0) {
            $sub->update(['status' => 'completed']);
        }
    }

    private function autoFill(SubscriptionMeal $slot, CarbonInterface $date): void
    {
        $meal = $this->dailyMenu->optionsFor($date)->first()
            ?? Meal::query()->active()->with('ingredients')->orderByDesc('is_featured')->first();
        if (! $meal) {
            throw new BusinessRuleException('No meal available to fill an empty slot.');
        }
        $this->writeSlot($slot, $meal->recipe(), $meal);
    }

    private function writeSlot(SubscriptionMeal $slot, array $recipe, ?Meal $meal, ?string $name = null): void
    {
        $totals = $this->resolver->resolve($recipe, 0);
        DB::transaction(function () use ($slot, $totals, $meal, $name) {
            $slot->ingredientLines()->delete();
            foreach ($totals->lines as $line) {
                $slot->ingredientLines()->create(['ingredient_id' => $line->ingredientId, 'amount' => $line->amount]);
            }
            $slot->update([
                'meal_id' => $meal?->id,
                'name' => mb_substr($name ?: ($meal?->name ?? 'Custom meal'), 0, 100),
                'calories' => $totals->calories,
                'protein' => $totals->protein,
                'carbs' => $totals->carbs,
                'fat' => $totals->fat,
                'weight_g' => $totals->weightG,
            ]);
        });
    }
}
