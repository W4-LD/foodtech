<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'user_id', 'meal_package_id', 'status', 'meals_total', 'price_cents', 'starts_on', 'ends_on',
        'delivery_address', 'delivery_lat', 'delivery_lng', 'delivery_instructions', 'phone', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'cancelled_at' => 'datetime',
            'delivery_lat' => 'float',
            'delivery_lng' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(MealPackage::class, 'meal_package_id');
    }

    public function meals(): HasMany
    {
        return $this->hasMany(SubscriptionMeal::class)->orderBy('delivery_date')->orderBy('time_slot');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Meals not yet delivered or skipped. */
    public function remainingMeals(): int
    {
        return $this->meals()->whereIn('status', ['scheduled', 'ordered'])->count();
    }

    public function deliveredMeals(): int
    {
        return $this->meals()->where('status', 'delivered')->count();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
