<?php

namespace App\Livewire;

use App\Exceptions\BusinessRuleException;
use App\Models\SavedMeal;
use App\Services\Ordering\Cart;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Your order')]
class CartPage extends Component
{
    public function setQuantity(string $id, int $qty, Cart $cart): void
    {
        if ($qty < 1) {
            $cart->remove($id);
        } else {
            $cart->update($id, ['quantity' => $qty]);
        }
        $this->dispatch('cart-updated');
    }

    public function remove(string $id, Cart $cart): void
    {
        $cart->remove($id);
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: __('Plate removed.'));
    }

    public function duplicate(string $id, Cart $cart): void
    {
        $item = collect($cart->items())->firstWhere('id', $id);
        if (! $item) {
            return;
        }
        try {
            $cart->add($item['ingredients'], 1, $item['meal_id'], $item['name'].' (copy)', $item['notes']);
            $this->dispatch('cart-updated');
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function save(string $id, Cart $cart): void
    {
        abort_unless(auth()->user()?->hasRole('customer'), 403);
        $item = collect($cart->items())->firstWhere('id', $id);
        if ($item) {
            SavedMeal::query()->create(['user_id' => auth()->id(), 'meal_id' => $item['meal_id'], 'name' => $item['name'], 'ingredients' => $item['ingredients']]);
            $this->dispatch('toast', message: __('Saved to your meals.'));
        }
    }

    public function render()
    {
        $cart = app(Cart::class);
        return view('livewire.cart-page', ['summary' => $cart->summary()]);
    }
}
