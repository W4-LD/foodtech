<?php

namespace App\Livewire;

use App\Exceptions\BusinessRuleException;
use App\Models\Meal;
use App\Models\MealCategory;
use App\Services\Ordering\Cart;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Menu')]
class Menu extends Component
{
    #[Url]
    public ?int $category = null;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $sort = 'featured';

    public function quickAdd(int $mealId, Cart $cart): void
    {
        $meal = Meal::query()->active()->with('ingredients')->findOrFail($mealId);
        try {
            $cart->add($meal->recipe(), 1, $meal->id, $meal->name);
            $this->dispatch('cart-updated');
            $this->dispatch('toast', message: __(':name added to your order.', ['name' => $meal->localized('name')]));
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $meals = Meal::query()->active()->with(['ingredients.stock', 'category'])
            ->when($this->category, fn ($q) => $q->where('meal_category_id', $this->category))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('description', 'like', "%{$this->search}%")))
            ->orderByDesc('is_featured')->orderBy('sort_order')->get()
            ->map(fn ($m) => ['meal' => $m, 't' => $m->totals(), 'available' => $m->isAvailable()]);

        $meals = match ($this->sort) {
            'protein' => $meals->sortByDesc(fn ($r) => $r['t']->protein),
            'calories' => $meals->sortBy(fn ($r) => $r['t']->calories),
            'price' => $meals->sortBy(fn ($r) => $r['t']->priceCents),
            default => $meals,
        };

        return view('livewire.menu', ['meals' => $meals->values(), 'categories' => MealCategory::query()->orderBy('sort_order')->get()]);
    }
}
