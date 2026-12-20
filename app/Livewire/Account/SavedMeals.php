<?php

namespace App\Livewire\Account;

use App\Exceptions\BusinessRuleException;
use App\Models\SavedMeal;
use App\Services\Ordering\Cart;
use App\Services\Ordering\PlateResolver;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Saved meals')]
class SavedMeals extends Component
{
    public function addToOrder(int $id, Cart $cart): void
    {
        $s = $this->find($id);
        try {
            $cart->add($s->ingredients, 1, $s->meal_id, $s->name);
            $this->dispatch('cart-updated');
            $this->dispatch('toast', message: __(':name added to your order.', ['name' => $s->name]));
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $s = $this->find($id);
        session()->put('builder.prefill', ['meal_id' => $s->meal_id, 'name' => $s->name, 'ingredients' => $s->ingredients]);

        return $this->redirectRoute('order.build');
    }

    public function delete(int $id): void
    {
        $this->find($id)->delete();
        $this->dispatch('toast', message: __('Removed.'));
    }

    private function find(int $id): SavedMeal
    {
        return SavedMeal::query()->where('user_id', auth()->id())->findOrFail($id);
    }

    public function render(): mixed
    {
        $resolver = app(PlateResolver::class);
        $cart = app(Cart::class);
        $rows = SavedMeal::query()->where('user_id', auth()->id())->latest()->get()->map(function ($s) use ($resolver, $cart) {
            try {
                return ['s' => $s, 't' => $resolver->resolve($s->ingredients, $cart->adjustmentFor($s->meal_id), strict: false), 'ok' => true];
            } catch (BusinessRuleException) {
                return ['s' => $s, 't' => null, 'ok' => false];
            }
        });

        return view('livewire.account.saved-meals', ['rows' => $rows]);
    }
}
