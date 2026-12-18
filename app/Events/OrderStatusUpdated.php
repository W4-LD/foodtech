<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Status changed. Goes to the kitchen, admins, the assigned driver, and the
 * order's tracking channel (named after the secret tracking-token hash, so
 * only people holding the tracking link can know it).
 */
class OrderStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public Order $order) {}

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('kitchen'), new PrivateChannel('admin'), new Channel($this->order->trackingChannel())];
        if ($driverId = $this->order->assignment?->driver_id) {
            $channels[] = new PrivateChannel('driver.'.$driverId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'OrderStatusUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->order->id,
            'code' => $this->order->code,
            'status' => $this->order->status->value,
            'label' => $this->order->status->label(),
        ];
    }
}
