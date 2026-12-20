<?php

namespace App\Models;

use App\Enums\RoleName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'locale', 'password', 'role_id', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function savedMeals(): HasMany
    {
        return $this->hasMany(SavedMeal::class);
    }

    public function roleName(): ?RoleName
    {
        return RoleName::tryFrom((string) $this->role?->name);
    }

    public function hasRole(RoleName|string ...$roles): bool
    {
        $mine = $this->role?->name;
        foreach ($roles as $r) {
            if ($mine === ($r instanceof RoleName ? $r->value : $r)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleName::Admin);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->role?->permissions->contains('name', $permission) ?? false;
    }

    public function homeRoute(): string
    {
        return $this->roleName()?->homeRoute() ?? 'home';
    }

    /** Language used for this user's notifications and e-mails. */
    public function preferredLocale(): string
    {
        return in_array($this->locale, array_keys(config('foodtech.locales')), true) ? $this->locale : config('app.locale', 'en');
    }
}
