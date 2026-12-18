<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredientStock extends Model
{
    protected $fillable = ['ingredient_id', 'quantity', 'low_stock_threshold'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'low_stock_threshold' => 'float'];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function isLow(): bool
    {
        return $this->quantity <= $this->low_stock_threshold;
    }
}
