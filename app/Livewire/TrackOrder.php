<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\TrackingController;
use App\Models\Order;
use App\Services\Delivery\DeliveryService;
use App\Services\Ordering\OrderService;
use App\Services\Ordering\OrderStatusService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Live order tracking. Reached three ways, each authorised:
 *  - /track/{token}          secret link (guests)
 *  - /track/order/{code}     after code + phone lookup in this session
 *  - /account/orders/{order} the signed-in owner
 */
#[Title('Track your order')]
class TrackOrder extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public string $access;     // token | code | account

    #[Locked]
    public ?string $token = null;

    public string $status = '';

    public bool $confirmCancel = false;

    public function mount(?string $token = null, ?string $code = null, $order = null): void
    {
        if ($token) {
            $found = app(OrderService::class)->findByTrackingToken($token);
            abort_unless($found, 404);
            $this->access = 'token';
            $this->token = $token;
        } elseif ($code) {
            $found = Order::query()->where('code', $code)->first();
            abort_unless($found && in_array($found->id, session('tracking.allowed', []), true), 403);
            $this->access = 'code';
        } else {
            $found = $order instanceof Order ? $order : Order::query()->find((int) $order);
            abort_unless($found, 404);
            $this->authorize('view', $found);
            $this->access = 'account';
        }
        $this->orderId = $found->id;
        $this->status = $found->status->value;
    }

    public function getListeners(): array
    {
        $channel = Order::query()->whereKey($this->orderId)->value('tracking_token_hash');

        return ["echo:tracking.{$channel},.OrderStatusUpdated" => 'statusChanged'];
    }

    public function statusChanged(): void
    {
        $this->status = Order::query()->whereKey($this->orderId)->value('status');
    }

    public function cancel(OrderStatusService $statuses): void
    {
        $order = Order::query()->findOrFail($this->orderId);
        try {
            $actor = $this->access === 'account' ? auth()->user() : null;
            $statuses->transition($order, OrderStatus::Cancelled, $actor, 'Cancelled by the customer', 'customer');
            $this->status = OrderStatus::Cancelled->value;
            $this->confirmCancel = false;
            $this->dispatch('toast', message: __('Your order has been cancelled.'));
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $order = Order::query()->with(['items.ingredients', 'items.meal', 'history', 'assignment.driver.user', 'assignment.latestLocation'])->findOrFail($this->orderId);
        if ($this->status !== '' && $this->status !== $order->status->value) {
            // Live (WebSocket or polling) status change: show a toast, also for guests.
            $this->dispatch('toast', type: $order->status === OrderStatus::Cancelled ? 'error' : 'success',
                message: __('Order :code: :status', ['code' => $order->code, 'status' => __($order->status->label())]));
        }
        $this->status = $order->status->value;
        $live = TrackingController::payload($order, app(DeliveryService::class));
        $pollUrl = match ($this->access) {
            'token' => route('track.live', $this->token),
            'code' => route('track.code.live', $order->code),
            default => route('account.orders.live', $order),
        };

        return view('livewire.track-order', [
            'order' => $order,
            'live' => $live,
            'pollUrl' => $pollUrl,
            'flow' => OrderStatus::flow(),
            'courier' => TrackingController::courier($order),
        ]);
    }
}
