<?php

namespace App\Enums;

/**
 * The 8 order statuses and who may move an order between them.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case AssignedToDriver = 'assigned_to_driver';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __(match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready',
            self::AssignedToDriver => 'Assigned to driver',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        });
    }

    public function customerMessage(): string
    {
        return __(match ($this) {
            self::Pending => 'We received your order and sent it to the kitchen.',
            self::Confirmed => 'The chef accepted your order.',
            self::Preparing => 'Your meals are being prepared.',
            self::Ready => 'Your meals are ready and waiting for a driver.',
            self::AssignedToDriver => 'A driver has been assigned to your order.',
            self::OutForDelivery => 'Your driver is on the way. Follow them live on the map.',
            self::Delivered => 'Delivered. Enjoy your meal!',
            self::Cancelled => 'Your order was cancelled.',
        });
    }

    /** Badge colors (Tailwind classes), always shown with the text label. */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 ring-amber-200',
            self::Confirmed => 'bg-sky-50 text-sky-800 ring-sky-200',
            self::Preparing => 'bg-orange-50 text-orange-800 ring-orange-200',
            self::Ready => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            self::AssignedToDriver => 'bg-indigo-50 text-indigo-800 ring-indigo-200',
            self::OutForDelivery => 'bg-violet-50 text-violet-800 ring-violet-200',
            self::Delivered => 'bg-stone-100 text-stone-700 ring-stone-200',
            self::Cancelled => 'bg-stone-100 text-stone-500 ring-stone-200',
        };
    }

    /** The normal forward path (used for progress bars). */
    public static function flow(): array
    {
        return [self::Pending, self::Confirmed, self::Preparing, self::Ready, self::AssignedToDriver, self::OutForDelivery, self::Delivered];
    }

    public function isActive(): bool
    {
        return ! in_array($this, [self::Delivered, self::Cancelled], true);
    }

    /** Statuses in which the kitchen still has the order. */
    public static function kitchen(): array
    {
        return [self::Pending, self::Confirmed, self::Preparing, self::Ready];
    }

    /**
     * Allowed transitions per actor role. Admins may do any listed move.
     *
     * @return array<string, array<string, list<self>>>  role => from => [to...]
     */
    public static function transitions(): array
    {
        return [
            'customer' => [
                self::Pending->value => [self::Cancelled],
            ],
            'chef' => [
                self::Pending->value => [self::Confirmed, self::Cancelled],
                self::Confirmed->value => [self::Preparing, self::Cancelled],
                self::Preparing->value => [self::Ready],
            ],
            'driver' => [
                self::AssignedToDriver->value => [self::OutForDelivery],
                self::OutForDelivery->value => [self::Delivered],
            ],
            'admin' => [
                self::Pending->value => [self::Confirmed, self::Cancelled],
                self::Confirmed->value => [self::Preparing, self::Cancelled],
                self::Preparing->value => [self::Ready, self::Cancelled],
                self::Ready->value => [self::AssignedToDriver, self::Cancelled],
                self::AssignedToDriver->value => [self::Ready, self::OutForDelivery, self::Cancelled],
                self::OutForDelivery->value => [self::Delivered, self::Cancelled],
            ],
        ];
    }

    public function canTransitionTo(self $to, string $role): bool
    {
        return in_array($to, self::transitions()[$role][$this->value] ?? [], true);
    }
}
