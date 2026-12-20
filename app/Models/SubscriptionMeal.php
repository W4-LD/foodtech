<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionMeal extends Model
{
    protected $fillable = [
        'subscription_id', 'delivery_date', 'time_slot', 'meal_id', 'name', 'status', 'order_id',
        'calories', 'protein', 'carbs', 'fat', 'weight_g',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'calories' => 'float',
            'protein' => 'float',
            'carbs' => 'float',
            'fat' => 'float',
            'weight_g' => 'float',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }

    public function ingredientLines(): HasMany
    {
        return $this->hasMany(SubscriptionMealIngredient::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isChosen(): bool
    {
        return $this->name !== null && $this->ingredientLines()->exists();
    }

    /** Customers may change a slot until the day before delivery. */
    public function isEditable(): bool
    {
        return $this->status === 'scheduled' && $this->delivery_date->isAfter(today());
    }

    public function recipe(): array
    {
        return $this->ingredientLines->map(fn ($l) => ['ingredient_id' => $l->ingredient_id, 'amount' => (float) $l->amount])->all();
    }

    public function displayName(): ?string
    {
        if ($this->name === null) {
            return null;
        }

        return $this->meal_id && $this->meal && $this->meal->name === $this->name ? (string) $this->meal->localized('name') : $this->name;
    }
}
