<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'chef');
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->hasRole('admin', 'chef')) {
            return true;
        }
        if ($user->hasRole('driver')) {
            return $order->assignment?->driver?->user_id === $user->id;
        }

        return $order->user_id === $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->status->canTransitionTo(\App\Enums\OrderStatus::Cancelled, 'customer');
    }

    public function updateStatus(User $user, Order $order): bool
    {
        return $user->hasRole('admin', 'chef');
    }

    public function assignDriver(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }
}
