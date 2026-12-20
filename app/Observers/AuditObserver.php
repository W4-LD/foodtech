<?php

namespace App\Observers;

use App\Enums\RoleName;
use App\Models\DailyMenuOption;
use App\Models\Driver;
use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Models\Meal;
use App\Models\MealCategory;
use App\Models\MealPackage;
use App\Models\Setting;
use App\Models\User;
use App\Models\Customer;
use App\Services\Notify;
use Illuminate\Database\Eloquent\Model;

/**
 * Turns changes made by people in the app (menu, packages, settings,
 * profiles, staff accounts, courier availability…) into notifications for
 * the roles concerned. Changes made by seeders or console commands (no
 * signed-in person) are ignored. One notification per subject per request.
 */
class AuditObserver
{
    private static array $sent = [];

    public function created(Model $m): void
    {
        $this->handle($m, 'created');
    }

    public function updated(Model $m): void
    {
        $this->handle($m, 'updated');
    }

    public function deleted(Model $m): void
    {
        $this->handle($m, 'deleted');
    }

    private function handle(Model $m, string $action): void
    {
        $actor = auth()->user();
        if (! $actor) {
            return;
        }

        match (true) {
            $m instanceof User => $this->user($m, $action, $actor),
            $m instanceof Customer => $action === 'updated' && $m->user_id === $actor->id && $this->once('profile', $actor->id)
                && $this->profile($m->user, $actor),
            $m instanceof Driver => $this->driver($m, $action, $actor),
            default => $this->catalog($m, $action, $actor),
        };
    }

    private function catalog(Model $m, string $action, User $actor): void
    {
        [$type, $name, $kitchen] = match (true) {
            $m instanceof Meal => ['meal', $m->name, true],
            $m instanceof Ingredient => ['ingredient', $m->name, true],
            $m instanceof MealPackage => ['package', $m->name, false],
            $m instanceof MealCategory, $m instanceof IngredientCategory => ['category', $m->name, true],
            $m instanceof DailyMenuOption => ['daily_menu', $m->date?->toDateString() ?? '', true],
            $m instanceof Setting => ['setting', __('Settings'), false],
            default => [null, null, false],
        };
        if (! $type || ($action === 'updated' && ! $this->meaningful($m)) || ! $this->once("$type:$name", $actor->id)) {
            return;
        }
        $p = ['type' => $type, 'action' => $action, 'name' => $name, 'actor' => $actor->name];
        $url = match ($type) {
            'meal' => route('admin.meals'), 'ingredient', 'category' => route('admin.ingredients'), 'package' => route('admin.packages'),
            'daily_menu' => route('admin.daily-menu'), default => route('admin.settings'),
        };
        Notify::admins('catalog_changed', $p, $url, 'info', $actor->id);
        if ($kitchen) {
            Notify::roles([RoleName::Chef], 'catalog_changed', $p, route('kitchen.board'), 'info', $actor->id);
        }
    }

    private function user(User $u, string $action, User $actor): void
    {
        if ($action === 'created') {
            // An admin created a staff account.
            if ($actor->id !== $u->id && $this->once('staff', $u->id)) {
                Notify::admins('staff_created', ['name' => $u->name, 'role' => __($u->roleName()?->label() ?? '')], route('admin.drivers'), 'info', $actor->id);
                Notify::user($u, 'welcome', ['name' => $u->name], route($u->homeRoute()), 'success');
            }

            return;
        }
        if ($action !== 'updated') {
            return;
        }
        if ($u->wasChanged('is_active') && $actor->id !== $u->id) {
            $p = ['name' => $u->name, 'state' => $u->is_active ? 'enabled' : 'disabled', 'actor' => $actor->name];
            Notify::admins('account_status', $p, route($u->hasRole('customer') ? 'admin.customers' : 'admin.drivers'), 'warning', $actor->id);
            if ($u->is_active) {
                Notify::user($u, 'account_status_self', $p, route($u->homeRoute()), 'success');
            }
        }
        if ($u->wasChanged('password') && $this->once('password', $u->id)) {
            Notify::user($u, 'password_changed', [], null, 'warning');
        }
        if ($u->wasChanged(['name', 'email', 'phone']) && $actor->id === $u->id && $this->once('profile', $u->id)) {
            $this->profile($u, $actor);
        }
    }

    private function profile(User $u, User $actor): bool
    {
        Notify::user($u, 'profile_updated', ['name' => $u->name], $u->hasRole('customer') ? route('account.profile') : null, 'success');
        if ($u->hasRole('customer')) {
            Notify::admins('profile_updated_staff', ['name' => $u->name], route('admin.customers'), 'info', $actor->id);
        }

        return true;
    }

    private function driver(Driver $d, string $action, User $actor): void
    {
        // GPS updates change last_lat/last_lng every few seconds: only availability and vehicle matter.
        if ($action === 'updated' && $d->wasChanged('is_available') && $this->once('duty', $d->id)) {
            Notify::admins('driver_availability', ['driver' => $d->user?->name ?? '', 'state' => $d->is_available ? 'on_duty' : 'off_duty'], route('admin.drivers'), 'info', $actor->id);
        }
    }

    private function meaningful(Model $m): bool
    {
        return collect($m->getChanges())->keys()->diff(['updated_at', 'created_at'])->isNotEmpty();
    }

    private function once(string $subject, int $userId): bool
    {
        $k = $subject.'|'.$userId;
        if (isset(self::$sent[$k])) {
            return false;
        }
        self::$sent[$k] = true;

        return true;
    }

    /** Tests run many requests in one process. */
    public static function flush(): void
    {
        self::$sent = [];
    }
}
