<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\TrackingController;
use App\Models\Driver;
use App\Models\Order;
use App\Services\Delivery\DeliveryService;
use App\Services\Ordering\OrderStatusService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class OrderShow extends Component
{
    #[Locked]
    public int $orderId;

    public ?int $driverId = null;

    public string $note = '';

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;
        $this->driverId = $order->assignment?->driver_id;
    }

    public function getListeners(): array
    {
        return ['echo-private:admin,.OrderStatusUpdated' => '$refresh'];
    }

    public function setStatus(string $to, OrderStatusService $statuses): void
    {
        try {
            $statuses->transition(Order::query()->findOrFail($this->orderId), OrderStatus::from($to), auth()->user(), $this->note ?: null, 'admin');
            $this->note = '';
            $this->dispatch('toast', message: __('Status updated.'));
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function assign(DeliveryService $delivery): void
    {
        $this->validate(['driverId' => 'required|exists:drivers,id']);
        try {
            $delivery->assign(Order::query()->findOrFail($this->orderId), Driver::query()->findOrFail($this->driverId), auth()->user());
            $this->dispatch('toast', message: __('Driver assigned and notified.'));
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function markPaid(): void
    {
        $order = Order::query()->findOrFail($this->orderId);
        $order->payments()->where('status', 'pending')->update(['status' => 'paid', 'paid_at' => now()]);
    }

    public function render()
    {
        $order = Order::query()->with(['items.ingredients', 'history.user', 'assignment.driver.user', 'assignment.latestLocation', 'payments', 'user'])->findOrFail($this->orderId);
        $drivers = Driver::query()->with('user')->withCount('activeAssignments')->whereHas('user', fn ($q) => $q->where('is_active', true))->get()->sortByDesc('is_available');

        return view('livewire.admin.order-show', [
            'order' => $order,
            'drivers' => $drivers,
            'next' => array_values(array_filter(OrderStatus::cases(), fn ($s) => $order->status->canTransitionTo($s, 'admin') && $s !== OrderStatus::AssignedToDriver)),
            'live' => TrackingController::payload($order, app(DeliveryService::class)),
            'courier' => TrackingController::courier($order),
        ])->title(__('Order :code', ['code' => $order->code]));
    }
}
