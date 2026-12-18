<?php

namespace App\Policies;

use App\Models\DeliveryAssignment;
use App\Models\User;

class DeliveryAssignmentPolicy
{
    public function view(User $user, DeliveryAssignment $a): bool
    {
        return $user->isAdmin() || $a->driver?->user_id === $user->id;
    }

    public function operate(User $user, DeliveryAssignment $a): bool
    {
        return $a->driver?->user_id === $user->id && $user->is_active;
    }
}
