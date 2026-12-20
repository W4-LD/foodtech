<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Subscribe;
use App\Livewire\SubscriptionPlanner;
use App\Models\Ingredient;
use App\Models\Meal;
use App\Models\MealPackage;
use App\Models\Subscription;
use App\Services\Ordering\OrderStatusService;
use App\Services\Subscriptions\DailyMenuService;
use App\Services\Subscriptions\SubscriptionService;
use Carbon\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    private function buy(string $type, array $weekdays = [1, 2, 3, 4, 5, 6, 7], array $slots = ['lunch']): Subscription
    {
        return app(SubscriptionService::class)->purchase($this->user('customer'), MealPackage::query()->where('type', $type)->first(), [
            'start_date' => today()->addDays(2)->toDateString(), 'weekdays' => $weekdays, 'time_slots' => $slots,
            'delivery_address' => 'Anfa', 'delivery_lat' => 35.7712, 'delivery_lng' => -5.8060, 'phone' => '0600000005', 'payment_method' => 'cash_on_delivery',
        ]);
    }

    public function test_purchase_through_the_page_creates_30_meals_and_a_pending_payment(): void
    {
        $this->actingAs($this->user('customer'));
        Livewire::test(Subscribe::class, ['package' => MealPackage::query()->where('type', 'customize')->first()])
            ->set('weekdays', ['1', '3', '5'])->set('timeSlots', ['lunch', 'dinner'])->set('accept', true)
            ->call('subscribe')->assertHasNoErrors();
        $sub = Subscription::query()->latest('id')->first();
        $this->assertSame(30, $sub->meals()->count());
        $this->assertSame(0, $sub->meals()->whereNotNull('name')->count());   // customize: customer chooses
        $this->assertTrue($sub->meals->every(fn ($m) => in_array($m->delivery_date->isoWeekday(), [1, 3, 5], true)));
        $this->assertSame('pending', $sub->payments()->first()->status);
        $this->assertSame(MealPackage::query()->where('type', 'customize')->value('price_cents'), $sub->price_cents);
    }

    public function test_schedule_that_cannot_fit_in_the_validity_period_is_refused(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->buy('standard', [6], ['lunch']);   // 30 Saturdays don't fit in 45 days
    }

    public function test_guests_must_log_in_to_subscribe(): void
    {
        $this->get('/plans/athlete/subscribe')->assertRedirect('/login');
    }

    public function test_standard_plan_only_allows_the_days_three_options(): void
    {
        $sub = $this->buy('standard');
        $slot = $sub->meals()->first();
        $options = app(DailyMenuService::class)->optionsFor($slot->delivery_date);
        $this->assertCount(3, $options);
        $this->assertSame($options->first()->id, $slot->meal_id);   // pre-selected

        $svc = app(SubscriptionService::class);
        $svc->setSlot($slot, $this->user('customer'), [], $options[2]->id);
        $this->assertSame($options[2]->id, $slot->fresh()->meal_id);

        $notOffered = Meal::query()->whereNotIn('id', $options->pluck('id'))->first();
        $this->expectException(BusinessRuleException::class);
        $svc->setSlot($slot->fresh(), $this->user('customer'), [], $notOffered->id);
    }

    public function test_customize_plan_requires_a_menu_meal_but_allows_gram_changes(): void
    {
        $sub = $this->buy('customize');
        $slot = $sub->meals()->first();
        $meal = Meal::query()->where('slug', 'classic-chicken-rice-bowl')->with('ingredients')->first();
        $recipe = array_map(fn ($l) => $l['ingredient_id'] === Ingredient::query()->where('slug', 'basmati-rice')->value('id') ? ['ingredient_id' => $l['ingredient_id'], 'amount' => 80] : $l, $meal->recipe());

        $svc = app(SubscriptionService::class);
        $svc->setSlot($slot, $this->user('customer'), $recipe, $meal->id);
        $this->assertEquals(80, $slot->fresh()->ingredientLines->firstWhere('ingredient_id', Ingredient::query()->where('slug', 'basmati-rice')->value('id'))->amount);

        $this->expectException(BusinessRuleException::class);
        $svc->setSlot($slot->fresh(), $this->user('customer'), $recipe, null);
    }

    public function test_athlete_plan_builds_from_any_ingredients_through_the_planner(): void
    {
        $sub = $this->buy('athlete');
        $slot = $sub->meals()->first();
        $turkey = Ingredient::query()->where('slug', 'turkey-breast')->first();
        $quinoa = Ingredient::query()->where('slug', 'quinoa')->first();
        $this->actingAs($this->user('customer'));
        Livewire::test(SubscriptionPlanner::class, ['subscription' => $sub])
            ->call('openSlot', $slot->id)->call('addIngredient', $turkey->id)->call('addIngredient', $quinoa->id)
            ->set('lines.0.amount', 300)->set('mealName', 'Leg day')->call('save')->assertSet('showEditor', false);
        $slot->refresh();
        $this->assertSame('Leg day', $slot->name);
        $this->assertEqualsWithDelta(405 + 144, (float) $slot->calories, 0.5);   // 300 g turkey + 120 g quinoa
    }

    public function test_meals_lock_the_day_before_delivery(): void
    {
        $sub = $this->buy('customize');
        $slot = $sub->meals()->first();
        $slot->update(['delivery_date' => today()]);   // delivery day itself: locked (tomorrow is still editable)
        $meal = Meal::query()->first();
        $this->expectException(BusinessRuleException::class);
        app(SubscriptionService::class)->setSlot($slot->fresh(), $this->user('customer'), $meal->recipe(), $meal->id);
    }

    public function test_daily_generation_creates_prepaid_kitchen_orders_and_delivery_completes_the_meal(): void
    {
        $sub = $this->buy('customize', slots: ['lunch', 'dinner']);
        $date = $sub->meals()->min('delivery_date');
        $this->artisan('foodtech:subscription-orders', ['date' => Carbon::parse($date)->toDateString()])->assertSuccessful();

        $orders = $sub->orders()->get();
        $this->assertCount(2, $orders);   // lunch + dinner
        $this->assertTrue($orders->every(fn ($o) => $o->total_cents === 0 && $o->type === 'subscription' && $o->payments()->doesntExist()));
        $this->assertSame(2, $sub->meals()->where('status', 'ordered')->count());
        $this->assertSame(2, $sub->meals()->where('status', 'ordered')->whereNotNull('name')->count());   // empty slots auto-filled

        // Running again does not duplicate.
        $this->artisan('foodtech:subscription-orders', ['date' => Carbon::parse($date)->toDateString()]);
        $this->assertCount(2, $sub->orders()->get());

        $o = $orders->first();
        $s = app(OrderStatusService::class);
        foreach (['confirmed', 'preparing', 'ready'] as $to) {
            $s->transition($o->fresh(), OrderStatus::from($to), $this->user('admin'));
        }
        $a = app(\App\Services\Delivery\DeliveryService::class)->assign($o->fresh(), $this->user('driver')->driver, $this->user('admin'));
        $d = app(\App\Services\Delivery\DeliveryService::class);
        $d->accept($a, $this->user('driver'));
        $d->start($a->fresh(), $this->user('driver'));
        $d->complete($a->fresh(), $this->user('driver'));
        $this->assertSame(1, $sub->fresh()->deliveredMeals());
    }

    public function test_cancelling_skips_upcoming_meals(): void
    {
        $sub = $this->buy('standard');
        $this->actingAs($this->user('customer'));
        Livewire::test(SubscriptionPlanner::class, ['subscription' => $sub])->call('cancelSubscription');
        $this->assertSame('cancelled', $sub->fresh()->status);
        $this->assertSame(30, $sub->meals()->where('status', 'skipped')->count());
    }

    public function test_other_customers_cannot_open_a_subscription(): void
    {
        $sub = $this->buy('standard');
        $this->actingAs(\App\Models\User::factory()->customer()->create())->get(route('account.subscriptions.show', $sub))->assertForbidden();
    }
}
