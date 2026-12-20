<?php

namespace App\Livewire;

use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\EditsPlate;
use App\Models\Meal;
use App\Models\SavedMeal;
use App\Services\Ordering\Cart;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Guided guest ordering:
 *  1. how many plates, identical or each different
 *  2. for each plate: start from a menu meal or from scratch
 *  3. adjust ingredients in grams (live price + nutrition)
 * Plates go to the session cart; nothing is ordered until checkout.
 */
#[Title('Build your order')]
class OrderBuilder extends Component
{
    use EditsPlate;

    #[Url(except: null)]
    public ?int $meal = null;

    #[Url(except: null)]
    public ?string $edit = null;

    public string $step = 'setup';      // setup | pick | edit

    public int $count = 1;

    public string $mode = 'same';       // same | different

    public int $current = 1;            // plate number being built (different mode)

    public array $built = [];           // finished plates in "different" mode

    public ?int $mealId = null;

    public string $name = '';

    public string $notes = '';

    public function mount(): void
    {
        if ($this->edit) {
            $item = collect(app(Cart::class)->items())->firstWhere('id', $this->edit);
            abort_unless($item, 404);
            $this->mealId = $item['meal_id'];
            $this->name = $item['name'];
            $this->notes = (string) $item['notes'];
            $this->count = $item['quantity'];
            $this->loadRecipe($item['ingredients']);
            $this->step = 'edit';

            return;
        }
        if ($prefill = session()->pull('builder.prefill')) {
            $this->mealId = $prefill['meal_id'] ?? null;
            $this->name = $prefill['name'] ?? '';
            $this->loadRecipe($prefill['ingredients'] ?? []);
            $this->step = 'edit';

            return;
        }
        if ($this->meal) {
            $this->chooseMeal($this->meal);
        }
    }

    public function startBuilding(): void
    {
        $this->validate(['count' => 'required|integer|min:1|max:'.Cart::MAX_QUANTITY, 'mode' => 'in:same,different']);
        if ($this->count === 1) {
            $this->mode = 'same';
        }
        if ($this->mode === 'different' && $this->count > Cart::MAX_ITEMS) {
            $this->addError('count', __('You can customize up to :n plates individually.', ['n' => Cart::MAX_ITEMS]));

            return;
        }
        $this->current = 1;
        $this->built = [];
        $this->step = 'pick';
    }

    public function chooseMeal(int $id): void
    {
        $meal = Meal::query()->active()->with('ingredients')->findOrFail($id);
        $this->mealId = $meal->id;
        $this->name = $meal->name;
        $this->loadRecipe($meal->recipe());
        $this->step = 'edit';
    }

    public function startFromScratch(): void
    {
        $this->mealId = null;
        $this->name = 'Custom plate';
        $this->lines = [];
        $this->pickerOpen = true;
        $this->step = 'edit';
    }

    public function useSaved(int $id): void
    {
        $saved = SavedMeal::query()->where('user_id', auth()->id())->findOrFail($id);
        $this->mealId = $saved->meal_id;
        $this->name = $saved->name;
        $this->loadRecipe($saved->ingredients);
        $this->step = 'edit';
    }

    public function resetToMeal(): void
    {
        if ($this->mealId) {
            $this->chooseMeal($this->mealId);
        }
    }

    public function back(): void
    {
        $this->step = $this->step === 'edit' && ! $this->edit ? 'pick' : 'setup';
    }

    /** Validates the current plate and moves on (next plate, or into the cart). */
    public function savePlate(Cart $cart)
    {
        $plate = $this->plate;
        if ($plate['error']) {
            $this->dispatch('toast', type: 'error', message: $plate['error']);

            return null;
        }
        $this->validate(['name' => 'required|string|max:100', 'notes' => 'nullable|string|max:300']);
        $recipe = $this->recipe();

        try {
            if ($this->edit) {
                $cart->update($this->edit, ['ingredients' => $recipe, 'notes' => $this->notes, 'name' => $this->name, 'quantity' => $this->count]);
                $this->dispatch('cart-updated');
                session()->flash('success', __('Plate updated.'));

                return $this->redirectRoute('cart', navigate: false);
            }

            if ($this->mode === 'same') {
                $cart->add($recipe, $this->count, $this->mealId, $this->name, $this->notes ?: null);

                return $this->finish($this->count);
            }

            $this->built[] = ['meal_id' => $this->mealId, 'name' => $this->name, 'ingredients' => $recipe, 'notes' => $this->notes ?: null];
            if ($this->current < $this->count) {
                $this->current++;
                $this->notes = '';
                $this->step = 'pick';
                $this->dispatch('toast', message: __('Plate :done saved. Now plate :next.', ['done' => $this->current - 1, 'next' => $this->current]));

                return null;
            }
            foreach ($this->built as $p) {
                $cart->add($p['ingredients'], 1, $p['meal_id'], $p['name'], $p['notes']);
            }

            return $this->finish(count($this->built));
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return null;
        }
    }

    public function saveToFavourites(): void
    {
        abort_unless(auth()->user()?->hasRole('customer'), 403);
        if ($this->plate['error']) {
            $this->dispatch('toast', type: 'error', message: $this->plate['error']);

            return;
        }
        SavedMeal::query()->create(['user_id' => auth()->id(), 'meal_id' => $this->mealId, 'name' => $this->name ?: 'My plate', 'ingredients' => $this->recipe()]);
        $this->dispatch('toast', message: __('Saved to your meals.'));
    }

    private function finish(int $plates)
    {
        $this->dispatch('cart-updated');
        session()->flash('success', $plates === 1 ? __('Plate added to your order.') : __(':n plates added to your order.', ['n' => $plates]));

        return $this->redirectRoute('cart');
    }

    protected function plateAdjustmentCents(): int
    {
        return app(Cart::class)->adjustmentFor($this->mealId);
    }

    protected function blockedIngredientIds(): array
    {
        return auth()->user()?->customer?->excluded_ingredient_ids ?? [];
    }

    #[Computed]
    public function meals()
    {
        return Meal::query()->active()->with('ingredients.stock')->orderByDesc('is_featured')->orderBy('sort_order')->get();
    }

    #[Computed]
    public function savedMeals()
    {
        return auth()->check() ? SavedMeal::query()->where('user_id', auth()->id())->latest()->take(6)->get() : collect();
    }

    public function render()
    {
        return view('livewire.order-builder', ['goals' => auth()->user()?->customer]);
    }
}
