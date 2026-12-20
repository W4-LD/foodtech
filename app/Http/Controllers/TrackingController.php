<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Driver;
use App\Models\Order;
use App\Services\Delivery\DeliveryService;
use App\Services\Ordering\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** JSON polling fallback for live tracking, plus the "order placed" page. */
class TrackingController extends Controller
{
    public function placed(Request $request, string $code)
    {
        $order = Order::query()->where('code', $code)->firstOrFail();
        $token = session('tracking_tokens.'.$order->code);
        abort_unless($token || ($request->user() && $request->user()->id === $order->user_id), 404);

        return view('order-placed', ['order' => $order->load('items'), 'token' => $token]);
    }

    public function byToken(string $token, OrderService $orders, DeliveryService $delivery): JsonResponse
    {
        $order = $orders->findByTrackingToken($token);
        abort_unless($order, 404);

        return response()->json($this->payload($order, $delivery));
    }

    public function byCode(string $code, DeliveryService $delivery): JsonResponse
    {
        $order = Order::query()->where('code', $code)->firstOrFail();
        abort_unless(in_array($order->id, session('tracking.allowed', []), true), 403);

        return response()->json($this->payload($order, $delivery));
    }

    public function byOrder(Request $request, Order $order, DeliveryService $delivery): JsonResponse
    {
        $this->authorize('view', $order);

        return response()->json($this->payload($order, $delivery));
    }

    public function fleet(): JsonResponse
    {
        return response()->json(self::fleetData());
    }

    public static function fleetData(): array
    {
        return Driver::query()->with(['user', 'activeAssignments.order'])->whereNotNull('last_lat')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))->get()
            ->map(fn (Driver $d) => [
                'driver_id' => $d->id,
                'name' => $d->user->name,
                'lat' => (float) $d->last_lat,
                'lng' => (float) $d->last_lng,
                'recorded_at' => $d->last_seen_at?->toIso8601String(),
                'order_code' => $d->activeAssignments->first()?->order?->code,
            ])->values()->all();
    }

    /**
     * Courier name and contact for the customer, only once a courier is
     * assigned and until the order is delivered.
     */
    public static function courier(Order $order): ?array
    {
        $order->loadMissing('assignment.driver.user');
        $driver = $order->assignment?->driver;
        if (! $driver?->user || ! in_array($order->status, [OrderStatus::AssignedToDriver, OrderStatus::OutForDelivery], true)) {
            return null;
        }

        return [
            'name' => $driver->user->name,
            'first_name' => \Illuminate\Support\Str::before($driver->user->name, ' '),
            'phone' => $driver->user->phone,
            'vehicle' => $driver->vehicle_type,
            'plate' => $driver->vehicle_plate,
            'status' => $order->status === OrderStatus::OutForDelivery ? __('On the way to you') : __('Will pick up your order soon'),
        ];
    }

    /** Driver position is only revealed while the order is out for delivery. */
    public static function payload(Order $order, DeliveryService $delivery): array
    {
        $order->loadMissing('assignment.latestLocation', 'assignment.driver.user');
        $loc = $order->status === OrderStatus::OutForDelivery ? $order->assignment?->latestLocation : null;

        return [
            'status' => $order->status->value,
            'label' => $order->status->label(),
            'driver' => $loc ? [
                'lat' => (float) $loc->lat,
                'lng' => (float) $loc->lng,
                'heading' => $loc->heading,
                'recorded_at' => $loc->recorded_at?->toIso8601String(),
                'eta_minutes' => $delivery->eta($order, $loc),
                'name' => \Illuminate\Support\Str::before($order->assignment->driver?->user?->name ?? 'Driver', ' '),
            ] : null,
        ];
    }
}
