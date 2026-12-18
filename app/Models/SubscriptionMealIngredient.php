<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionMealIngredient extends Model
{
    public $timestamps = false;

    protected $fillable = ['subscription_meal_id', 'ingredient_id', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'float'];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
