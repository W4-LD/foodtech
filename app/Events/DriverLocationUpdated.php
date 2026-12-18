<?php

namespace App\Events;

use App\Models\DriverLocation;
use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class DriverLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public Order $order, public DriverLocation $location, public ?int $etaMinutes) {}

    public function broadcastOn(): array
    {
        return [new Channel($this->order->trackingChannel()), new PrivateChannel('admin')];
    }

    public function broadcastAs(): string
    {
        return 'DriverLocationUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->order->id,
            'order_code' => $this->order->code,
            'driver_id' => $this->location->driver_id,
            'name' => \Illuminate\Support\Str::before(\App\Models\Driver::query()->find($this->location->driver_id)?->user?->name ?? 'Driver', ' '),
            'lat' => $this->location->lat,
            'lng' => $this->location->lng,
            'heading' => $this->location->heading,
            'recorded_at' => $this->location->recorded_at?->toIso8601String(),
            'eta_minutes' => $this->etaMinutes,
        ];
    }
}
