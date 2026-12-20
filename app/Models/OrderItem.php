<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'meal_id', 'name', 'quantity', 'unit_price_cents', 'line_total_cents',
        'calories', 'protein', 'carbs', 'fat', 'weight_g', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_cents' => 'integer',
            'line_total_cents' => 'integer',
            'calories' => 'float',
            'protein' => 'float',
            'carbs' => 'float',
            'fat' => 'float',
            'weight_g' => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(OrderItemIngredient::class);
    }

    /** The plate name in the reader's language (menu meals are translated; custom names stay as written). */
    public function displayName(): string
    {
        return $this->meal_id && $this->meal && $this->meal->name === $this->name ? (string) $this->meal->localized('name') : (string) $this->name;
    }
}
