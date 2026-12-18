<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Models\Driver;
use App\Models\IngredientStock;
use App\Models\Order;
use App\Models\Subscription;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Overview')]
class Dashboard extends Component
{
    public function getListeners(): array
    {
        return ['echo-private:admin,.OrderPlaced' => '$refresh', 'echo-private:admin,.OrderStatusUpdated' => '$refresh'];
    }

    public function render()
    {
        $today = Order::query()->whereDate('created_at', today());
        $valid = fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled->value);
        $delivered = Order::query()->whereDate('delivered_at', today())->whereNotNull('out_for_delivery_at')->get(['out_for_delivery_at', 'delivered_at', 'created_at']);

        return view('livewire.admin.dashboard', [
            'ordersToday' => (clone $today)->count(),
            'revenueToday' => (clone $today)->where($valid)->sum('total_cents'),
            'activeSubs' => Subscription::query()->where('status', 'active')->count(),
            'subRevenueMonth' => Subscription::query()->where('created_at', '>=', now()->startOfMonth())->where('status', '!=', 'cancelled')->sum('price_cents'),
            'byStatus' => Order::query()->whereIn('status', array_map(fn ($s) => $s->value, array_filter(OrderStatus::cases(), fn ($s) => $s->isActive())))
                ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'lowStock' => IngredientStock::query()->with('ingredient')->whereColumn('quantity', '<=', 'low_stock_threshold')->get(),
            'driversOnline' => Driver::query()->where('is_available', true)->whereHas('user', fn ($q) => $q->where('is_active', true))->count(),
            'driversSharing' => Driver::query()->where('last_seen_at', '>=', now()->subMinutes(2))->count(),
            'avgDelivery' => $delivered->isNotEmpty() ? round($delivered->avg(fn ($o) => $o->created_at->diffInMinutes($o->delivered_at))) : null,
            'readyUnassigned' => Order::query()->where('status', OrderStatus::Ready->value)->count(),
            'recent' => Order::query()->latest()->take(8)->get(),
            'notifications' => auth()->user()->notifications()->take(8)->get(),
        ]);
    }
}
