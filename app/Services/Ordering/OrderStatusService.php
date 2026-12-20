<?php

namespace App\Services\Ordering;

use App\Enums\OrderStatus;
use App\Events\OrderStatusUpdated;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\SubscriptionMeal;
use App\Models\User;
use App\Services\Notify;
use App\Enums\RoleName;
use Illuminate\Support\Facades\DB;

/**
 * The only way an order changes status. Checks who may make the move,
 * uses an optimistic lock so two people can't double-update, records
 * history, keeps stock/subscription/delivery in sync, and notifies.
 */
class OrderStatusService
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * @param  string|null  $asRole  role to check against; defaults to the actor's role (or "customer" for guests)
     */
    public function transition(Order $order, OrderStatus $to, ?User $actor, ?string $note = null, ?string $asRole = null): Order
    {
        $from = $order->status;
        $role = $asRole ?? ($actor?->roleName()?->value ?? 'customer');

        if ($role === 'customer' && $actor && $order->user_id !== $actor->id) {
            throw new BusinessRuleException(__('You can only change your own orders.'));
        }
        if (! $from->canTransitionTo($to, $role)) {
            throw new BusinessRuleException(__('This order can\'t move from “:from” to “:to”.', ['from' => $from->label(), 'to' => $to->label()]));
        }

        DB::transaction(function () use ($order, $from, $to, $actor, $note) {
            $stamps = match ($to) {
                OrderStatus::Confirmed => ['confirmed_at' => now()],
                OrderStatus::Ready => ['ready_at' => now()],
                OrderStatus::OutForDelivery => ['out_for_delivery_at' => now()],
                OrderStatus::Delivered => ['delivered_at' => now()],
                OrderStatus::Cancelled => ['cancelled_at' => now(), 'cancel_reason' => $note],
                default => [],
            };
            $updated = Order::query()->whereKey($order->id)->where('status', $from->value)
                ->update(['status' => $to->value, 'updated_at' => now()] + $stamps);
            if ($updated === 0) {
                throw new BusinessRuleException(__('This order was just updated by someone else. Refresh and try again.'));
            }

            OrderStatusHistory::create([
                'order_id' => $order->id, 'from_status' => $from, 'to_status' => $to, 'user_id' => $actor?->id, 'note' => $note,
            ]);

            if ($to === OrderStatus::Confirmed && config('foodtech.stock.deduct_on') === 'confirmed') {
                $need = [];
                foreach ($order->items()->with('ingredients')->get() as $item) {
                    foreach ($item->ingredients as $ing) {
                        if ($ing->ingredient_id) {
                            $need[$ing->ingredient_id] = ($need[$ing->ingredient_id] ?? 0) + $ing->amount * $item->quantity;
                        }
                    }
                }
                $this->stock->reserve($need, $order->id);
            }

            if ($to === OrderStatus::Cancelled) {
                $this->stock->release($order->id);
                $order->assignment?->update(['status' => 'failed']);
                SubscriptionMeal::query()->where('order_id', $order->id)->update(['status' => 'skipped']);
                $order->payments()->where('status', 'pending')->update(['status' => 'failed']);
            }
            if ($to === OrderStatus::Delivered) {
                SubscriptionMeal::query()->where('order_id', $order->id)->update(['status' => 'delivered']);
                $order->assignment?->update(['status' => 'delivered', 'delivered_at' => now()]);
                // Cash collected at the door.
                $order->payments()->where('method', 'cash_on_delivery')->where('status', 'pending')
                    ->update(['status' => 'paid', 'paid_at' => now()]);
            }
            if ($to === OrderStatus::Ready && $from === OrderStatus::AssignedToDriver) {
                $order->assignment()->delete(); // unassigned by admin
            }
        });

        $order->refresh();
        if ($to === OrderStatus::Delivered && $order->subscription) {
            app(\App\Services\Subscriptions\SubscriptionService::class)->refreshCompletion($order->subscription);
        }
        broadcast_safely(new OrderStatusUpdated($order));
        $this->notifyChange($order, $to, $actor, $note);

        return $order;
    }

    /** Tell everyone concerned: the customer, the admins, the kitchen and the assigned courier. */
    private function notifyChange(Order $order, OrderStatus $to, ?User $actor, ?string $note): void
    {
        $level = match ($to) { OrderStatus::Cancelled => 'danger', OrderStatus::Delivered => 'success', default => 'info' };
        $p = ['code' => $order->code, 'status' => $to->value, 'actor' => $actor?->name ?? __('Customer'), 'note' => (string) $note];

        // The courier's name is sent by the delivery service when a driver is assigned.
        if ($to !== OrderStatus::AssignedToDriver) {
            Notify::user($order->user, 'order_status', $p, route('account.orders.show', $order), $level);
        }
        Notify::admins('order_status_staff', $p, route('admin.orders.show', $order), $level, $actor?->id);
        if (in_array($to, [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Cancelled], true)) {
            Notify::roles([RoleName::Chef], 'order_status_staff', $p, route('kitchen.board'), $level, $actor?->id);
        }
        $driverUser = $order->assignment?->driver?->user;
        if ($driverUser && $driverUser->id !== $actor?->id && in_array($to, [OrderStatus::Cancelled, OrderStatus::Delivered], true)) {
            Notify::user($driverUser, 'order_status_staff', $p, route('driver.home'), $level);
        }
        if ($to === OrderStatus::Ready) {
            Notify::admins('order_ready', $p, route('admin.orders.show', $order), 'warning');
            Notify::availableDrivers('order_ready_drivers', [], route('driver.home'));   // no order details: couriers only see their own deliveries
        }
    }
}
