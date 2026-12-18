<?php

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemIngredient;
use App\Models\StockMovement;
use App\Models\Subscription;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $orders = Order::query()->whereBetween('created_at', $range);
        $valid = (clone $orders)->where('status', '!=', OrderStatus::Cancelled->value);
        $count = (clone $orders)->count();
        $cancelled = (clone $orders)->where('status', OrderStatus::Cancelled->value)->count();
        $paidOrders = (clone $valid)->where('type', 'single');

        $byDay = (clone $valid)->get(['created_at', 'total_cents'])->groupBy(fn ($o) => $o->created_at->toDateString())->map(fn ($g) => ['orders' => $g->count(), 'revenue' => $g->sum('total_cents')]);
        $days = collect(CarbonPeriod::create($range[0], '1 day', $range[1]))->map(fn ($d) => ['date' => $d->toDateString()] + ($byDay[$d->toDateString()] ?? ['orders' => 0, 'revenue' => 0]));

        $validIds = (clone $valid)->pluck('id');

        return [
            'orders' => $count,
            'cancelled' => $cancelled,
            'cancel_rate' => $count ? round($cancelled / $count * 100, 1) : 0,
            'revenue' => (clone $paidOrders)->sum('total_cents'),
            'avg_order' => (int) round((clone $paidOrders)->avg('total_cents') ?? 0),
            'guest_share' => $count ? round((clone $orders)->whereNull('user_id')->count() / $count * 100) : 0,
            'subscription_sales' => Subscription::query()->whereBetween('created_at', $range)->where('status', '!=', 'cancelled')->sum('price_cents'),
            'subscriptions_sold' => Subscription::query()->with('package')->whereBetween('created_at', $range)->where('status', '!=', 'cancelled')->get()->groupBy(fn ($s) => $s->package->name)->map->count(),
            'days' => $days->values(),
            'top_meals' => OrderItem::query()->whereIn('order_id', $validIds)->select('name', DB::raw('sum(quantity) as qty'), DB::raw('sum(line_total_cents) as revenue'))
                ->groupBy('name')->orderByDesc('qty')->take(8)->get(),
            'ingredients' => OrderItemIngredient::query()->join('order_items', 'order_items.id', '=', 'order_item_ingredients.order_item_id')
                ->whereIn('order_items.order_id', $validIds)
                ->select('order_item_ingredients.name', 'order_item_ingredients.unit', DB::raw('sum(order_item_ingredients.amount * order_items.quantity) as used'))
                ->groupBy('order_item_ingredients.name', 'order_item_ingredients.unit')->orderByDesc('used')->take(12)->get(),
            'waste' => StockMovement::query()->with('ingredient')->whereBetween('created_at', $range)->where('reason', 'waste')
                ->select('ingredient_id', DB::raw('sum('.DB::getQueryGrammar()->wrap('change').') as total'))->groupBy('ingredient_id')->get()
                ->each(fn ($w) => $w->qty = abs((float) $w->total)),
        ];
    }
}
