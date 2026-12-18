<?php

namespace App\Livewire\Kitchen;

use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\User;
use App\Notifications\StaffAlert;
use App\Services\Ordering\OrderStatusService;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Kitchen board')]
class Board extends Component
{
    public ?int $rejecting = null;

    public string $rejectReason = '';

    public bool $showReject = false;

    public function getListeners(): array
    {
        return [
            'echo-private:kitchen,.OrderPlaced' => 'orderPlaced',
            'echo-private:kitchen,.OrderStatusUpdated' => '$refresh',
        ];
    }

    public function orderPlaced(array $payload): void
    {
        $this->dispatch('toast', message: 'New order '.($payload['code'] ?? ''));
    }

    public function move(int $id, string $to, OrderStatusService $statuses): void
    {
        $order = Order::query()->findOrFail($id);
        $this->authorize('updateStatus', $order);
        try {
            $statuses->transition($order, OrderStatus::from($to), auth()->user(), null, 'chef');
            if ($to === OrderStatus::Confirmed->value) {
                $this->alertTeam($order, "Order {$order->code} accepted by the kitchen", $order->plateCount().' plate(s) — now in preparation queue.');
            }
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function askReject(int $id): void
    {
        $this->rejecting = $id;
        $this->rejectReason = '';
        $this->showReject = true;
    }

    public function reject(OrderStatusService $statuses): void
    {
        $this->validate(['rejectReason' => 'required|string|min:3|max:250']);
        $order = Order::query()->findOrFail($this->rejecting);
        $this->authorize('updateStatus', $order);
        try {
            $statuses->transition($order, OrderStatus::Cancelled, auth()->user(), 'Rejected by kitchen: '.$this->rejectReason, 'chef');
            $order->update(['cancel_reason' => $this->rejectReason]);
            $this->alertTeam($order, "Order {$order->code} rejected by the kitchen", $this->rejectReason);
            $this->showReject = false;
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    private function alertTeam(Order $order, string $title, string $body): void
    {
        $admins = User::query()->whereHas('role', fn ($q) => $q->where('name', RoleName::Admin->value))->where('is_active', true)->get();
        Notification::send($admins, new StaffAlert($title, $body, route('admin.orders.show', $order)));
        $drivers = User::query()->whereHas('role', fn ($q) => $q->where('name', RoleName::Driver->value))->where('is_active', true)
            ->whereHas('driver', fn ($q) => $q->where('is_available', true))->get();
        Notification::send($drivers, new StaffAlert($title, 'Delivery team heads-up: '.$body));
    }

    public function render()
    {
        $orders = Order::query()->with('items.ingredients')
            ->whereIn('status', array_map(fn ($s) => $s->value, OrderStatus::kitchen()))
            ->orderByRaw('preferred_delivery_at is null desc')->orderBy('preferred_delivery_at')->orderBy('created_at')
            ->get()->groupBy(fn ($o) => $o->status->value);

        return view('livewire.kitchen.board', ['columns' => OrderStatus::kitchen(), 'orders' => $orders]);
    }
}
