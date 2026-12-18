<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    public function view(User $user, Subscription $sub): bool
    {
        return $sub->user_id === $user->id || $user->hasRole('admin', 'chef');
    }

    public function update(User $user, Subscription $sub): bool
    {
        return ($sub->user_id === $user->id && $sub->isActive()) || $user->isAdmin();
    }
}
