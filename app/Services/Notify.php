<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Sends a SystemNotification (database + real-time push) to users or roles.
 * A failing channel (e.g. the WebSocket server is down) never breaks the
 * business action: the notification is still saved and shown by polling.
 */
class Notify
{
    public static function user(?User $user, string $key, array $params = [], ?string $url = null, string $level = 'info'): void
    {
        if ($user && $user->is_active) {
            self::deliver(collect([$user]), $key, $params, $url, $level);
        }
    }

    /**
     * @param  list<RoleName|string>  $roles
     * @param  int|null  $except  user id not to notify (usually the person who made the change)
     */
    public static function roles(array $roles, string $key, array $params = [], ?string $url = null, string $level = 'info', ?int $except = null, ?callable $filter = null): void
    {
        $names = array_map(fn ($r) => $r instanceof RoleName ? $r->value : $r, $roles);
        $users = User::query()->where('is_active', true)->whereHas('role', fn ($q) => $q->whereIn('name', $names))
            ->when($except, fn ($q) => $q->whereKeyNot($except))->get();
        self::deliver($filter ? $users->filter($filter) : $users, $key, $params, $url, $level);
    }

    public static function admins(string $key, array $params = [], ?string $url = null, string $level = 'info', ?int $except = null): void
    {
        self::roles([RoleName::Admin], $key, $params, $url, $level, $except);
    }

    /** Drivers who are on duty. */
    public static function availableDrivers(string $key, array $params = [], ?string $url = null, string $level = 'info'): void
    {
        self::roles([RoleName::Driver], $key, $params, $url, $level, null, fn (User $u) => (bool) $u->driver?->is_available);
    }

    private static function deliver(Collection $users, string $key, array $params, ?string $url, string $level): void
    {
        foreach ($users as $user) {
            try {
                $user->notify(new SystemNotification($key, $params, $url, $level));
            } catch (\Throwable $e) {
                // The database channel runs first, so the notification is stored; only the live push failed.
                Log::warning('Notification delivery failed: '.$e->getMessage(), ['key' => $key, 'user' => $user->id]);
            }
        }
    }
}
