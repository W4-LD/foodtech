<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Personal notifications (bell + toast) for every signed-in user.
Broadcast::channel('App.Models.User.{id}', fn (User $user, int $id) => $user->id === $id);

// Kitchen board: chefs and admins.
Broadcast::channel('kitchen', fn (User $user) => $user->is_active && $user->hasRole('chef', 'admin'));

// Admin dashboard and live driver map.
Broadcast::channel('admin', fn (User $user) => $user->is_active && $user->isAdmin());

// A driver only receives their own assignments.
Broadcast::channel('driver.{driverId}', fn (User $user, int $driverId) => $user->is_active && $user->driver?->id === $driverId);

// Order tracking uses a PUBLIC channel named after the sha256 of the
// secret tracking token ("tracking.<64 hex>"). Knowing the channel name
// already requires the token, so no extra authorization is needed and
// guests can subscribe without an account.
