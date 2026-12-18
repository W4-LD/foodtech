<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Tells admins (dispatch) that an order is ready and needs a driver. */
class OrderReadyForDelivery extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'code' => $this->order->code,
            'title' => "Order {$this->order->code} is ready",
            'body' => 'Assign a driver to deliver it.',
        ];
    }
}
