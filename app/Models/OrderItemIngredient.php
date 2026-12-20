<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemIngredient extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_item_id', 'ingredient_id', 'name', 'unit', 'amount', 'price_cents', 'calories', 'protein', 'carbs', 'fat'];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'price_cents' => 'integer',
            'calories' => 'float',
            'protein' => 'float',
            'carbs' => 'float',
            'fat' => 'float',
        ];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function displayName(): string
    {
        return (string) ($this->ingredient?->localized('name') ?? $this->name);
    }
}
