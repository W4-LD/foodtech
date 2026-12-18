<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to registered customers whenever their order changes status. */
class OrderStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return config('foodtech.notifications.mail') ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'code' => $this->order->code,
            'status' => $this->order->status->value,
            'title' => "Order {$this->order->code}: {$this->order->status->label()}",
            'body' => $this->order->status->customerMessage(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order {$this->order->code}: {$this->order->status->label()}")
            ->line($this->order->status->customerMessage())
            ->action('View order', route('account.orders.show', $this->order));
    }
}
