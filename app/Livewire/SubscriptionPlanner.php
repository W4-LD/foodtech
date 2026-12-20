<?php

namespace App\Livewire;

use App\Enums\PackageType;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\EditsPlate;
use App\Models\Meal;
use App\Models\SavedMeal;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Services\Subscriptions\DailyMenuService;
use App\Services\Subscriptions\SubscriptionService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Plan the meals of a subscription. Rules depend on the package:
 *  - Standard:  one of the day's 3 options
 *  - Customize: a menu meal, with grams adjustable
 *  - Athlete:   any ingredients, any grams (within limits)
 */
class SubscriptionPlanner extends Component
{
    use EditsPlate;

    #[Locked]
    public int $subscriptionId;

    public ?int $editingSlot = null;

    public ?int $baseMealId = null;

    public string $mealName = '';

    public bool $showEditor = false;

    public bool $confirmCancel = false;

    public function mount(Subscription $subscription): void
    {
        $this->authorize('view', $subscription);
        $this->subscriptionId = $subscription->id;
    }

    #[Computed]
    public function subscription(): Subscription
    {
        return Subscription::query()->with(['package', 'user', 'meals' => fn ($q) => $q->orderBy('delivery_date')->orderByRaw("case time_slot when 'lunch' then 0 else 1 end"), 'meals.ingredientLines'])->findOrFail($this->subscriptionId);
    }

    #[Computed]
    public function slot(): ?SubscriptionMeal
    {
        return $this->editingSlot ? $this->subscription->meals->firstWhere('id', $this->editingSlot) : null;
    }

    public function openSlot(int $id): void
    {
        $this->authorize('update', $this->subscription);
        $slot = $this->subscription->meals->firstWhere('id', $id);
        abort_unless($slot, 404);
        if (! $slot->isEditable()) {
            $this->dispatch('toast', type: 'error', message: __('This meal can no longer be changed.'));

            return;
        }
        $this->editingSlot = $slot->id;
        $this->baseMealId = $slot->meal_id;
        $this->mealName = (string) $slot->name;
        $this->loadRecipe($slot->ingredientLines->map(fn ($l) => ['ingredient_id' => $l->ingredient_id, 'amount' => (float) $l->amount])->all());
        if ($this->type() === PackageType::Athlete && ! $this->lines) {
            $this->pickerOpen = true;
        }
        $this->showEditor = true;
        unset($this->slot);
    }

    public function pickMeal(int $mealId): void
    {
        $meal = Meal::query()->active()->with('ingredients')->findOrFail($mealId);
        if ($this->type() === PackageType::Standard) {
            $this->saveSlot($meal->id, $meal->recipe(), $meal->name);

            return;
        }
        $this->baseMealId = $meal->id;
        $this->mealName = $meal->name;
        $this->loadRecipe($meal->recipe());
    }

    public function useSaved(int $id): void
    {
        $saved = SavedMeal::query()->where('user_id', $this->subscription->user_id)->findOrFail($id);
        if ($this->type() === PackageType::Customize && ! $saved->meal_id) {
            $this->dispatch('toast', type: 'error', message: __('In the Customize plan each meal must start from a menu meal.'));

            return;
        }
        $this->baseMealId = $saved->meal_id;
        $this->mealName = $saved->name;
        $this->loadRecipe($saved->ingredients);
    }

    public function save(): void
    {
        if ($this->plate['error']) {
            $this->dispatch('toast', type: 'error', message: $this->plate['error']);

            return;
        }
        $this->saveSlot($this->baseMealId, $this->recipe(), $this->mealName ?: null);
    }

    public function copyToEmpty(SubscriptionService $subs): void
    {
        $this->authorize('update', $this->subscription);
        $slot = $this->slot;
        if (! $slot?->isChosen()) {
            return;
        }
        $n = $subs->fillEmptyFrom($slot, auth()->user());
        unset($this->subscription);
        $this->dispatch('toast', message: $n ? __('Copied to :n empty meal(s).', ['n' => $n]) : __('No empty meals to fill.'));
    }

    public function cancelSubscription(SubscriptionService $subs): void
    {
        $this->authorize('update', $this->subscription);
        $subs->cancel($this->subscription, auth()->user());
        $this->confirmCancel = false;
        unset($this->subscription);
        $this->dispatch('toast', message: __('Subscription cancelled. Upcoming meals were skipped.'));
    }

    private function saveSlot(?int $mealId, array $recipe, ?string $name): void
    {
        $this->authorize('update', $this->subscription);
        try {
            app(SubscriptionService::class)->setSlot($this->slot, auth()->user(), $recipe, $mealId, $name);
            unset($this->subscription, $this->slot);
            $this->dispatch('toast', message: __('Meal saved.'));
            $this->showEditor = false;
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    private function type(): PackageType
    {
        return $this->subscription->package->type;
    }

    protected function blockedIngredientIds(): array
    {
        return $this->subscription->user->customer?->excluded_ingredient_ids ?? [];
    }

    #[Computed]
    public function options()
    {
        if (! $this->slot) {
            return collect();
        }

        return $this->type() === PackageType::Standard
            ? app(DailyMenuService::class)->optionsFor($this->slot->delivery_date)
            : Meal::query()->active()->with('ingredients.stock')->orderBy('sort_order')->get();
    }

    public function render()
    {
        $sub = $this->subscription;
        $isAdmin = auth()->user()->isAdmin();

        return view('livewire.subscription-planner', [
            'sub' => $sub,
            'weeks' => $sub->meals->groupBy(fn ($m) => $m->delivery_date->copy()->startOfWeek()->toDateString()),
            'type' => $sub->package->type,
            'goals' => $sub->user->customer,
            'saved' => SavedMeal::query()->where('user_id', $sub->user_id)->latest()->take(8)->get(),
            'isAdmin' => $isAdmin,
        ])->layout($isAdmin ? 'components.layouts.staff' : 'components.layouts.app', ['title' => $sub->package->localized('name')]);
    }
}
