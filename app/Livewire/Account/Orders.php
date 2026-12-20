<?php

namespace App\Livewire\Account;

use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Services\Ordering\Cart;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('My orders')]
class Orders extends Component
{
    use WithPagination;

    /** Re-order: copies the plates (current prices apply) into the cart. */
    public function reorder(int $id, Cart $cart)
    {
        $order = Order::query()->where('user_id', auth()->id())->with('items.ingredients')->findOrFail($id);
        try {
            foreach ($order->items as $item) {
                $cart->add($item->ingredients->whereNotNull('ingredient_id')->map(fn ($i) => ['ingredient_id' => $i->ingredient_id, 'amount' => (float) $i->amount])->values()->all(),
                    $item->quantity, $item->meal_id, $item->name, $item->notes);
            }
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return null;
        }
        session()->flash('success', __('Plates added to your order. Prices are updated to today\'s menu.'));

        return $this->redirectRoute('cart');
    }

    public function render()
    {
        return view('livewire.account.orders', ['orders' => auth()->user()->orders()->withCount('items')->latest()->paginate(12)]);
    }
}
