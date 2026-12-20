<?php

namespace App\Livewire\Account;

use App\Enums\OrderStatus;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('My dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        $active = $user->orders()->whereNotIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value])->latest()->get();
        // The order currently with a courier gets a live map and contact card on the dashboard.
        $onTheWay = $active->first(fn ($o) => in_array($o->status, [OrderStatus::OutForDelivery, OrderStatus::AssignedToDriver], true));
        $sub = $user->subscriptions()->with('package')->where('status', 'active')->latest()->first();
        $next = $sub?->meals()->where('status', 'scheduled')->whereDate('delivery_date', '>=', today())->orderBy('delivery_date')->take(4)->get() ?? collect();
        $weekOrders = $user->orders()->where('status', OrderStatus::Delivered->value)->where('delivered_at', '>=', now()->subDays(7))->get();

        return view('livewire.account.dashboard', [
            'user' => $user,
            'customer' => $user->customer,
            'active' => $active,
            'onTheWay' => $onTheWay,
            'live' => $onTheWay ? \App\Http\Controllers\TrackingController::payload($onTheWay, app(\App\Services\Delivery\DeliveryService::class)) : null,
            'courier' => $onTheWay ? \App\Http\Controllers\TrackingController::courier($onTheWay) : null,
            'sub' => $sub,
            'next' => $next,
            'recent' => $user->orders()->latest()->take(5)->get(),
            'week' => ['orders' => $weekOrders->count(), 'kcal' => $weekOrders->sum('total_calories'), 'protein' => $weekOrders->sum('total_protein')],
            'notifications' => $user->notifications()->take(5)->get(),
        ]);
    }
}
