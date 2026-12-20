<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

/**
 * Price and nutrition are per `base_amount` of `unit`
 * (per 100 g for unit "g", per 1 piece for unit "piece").
 */
class Ingredient extends Model
{
    use HasTranslations;

    protected $fillable = ['translations',
        'ingredient_category_id', 'name', 'slug', 'description', 'image_path', 'unit', 'base_amount', 'grams_per_piece',
        'price_cents', 'calories', 'protein', 'carbs', 'fat', 'default_amount', 'min_amount', 'max_amount',
        'step', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'float',
            'grams_per_piece' => 'float',
            'price_cents' => 'integer',
            'calories' => 'float',
            'protein' => 'float',
            'carbs' => 'float',
            'fat' => 'float',
            'default_amount' => 'float',
            'min_amount' => 'float',
            'max_amount' => 'float',
            'step' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IngredientCategory::class, 'ingredient_category_id');
    }

    public function stock(): HasOne
    {
        return $this->hasOne(IngredientStock::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function availableQuantity(): float
    {
        return (float) ($this->stock?->quantity ?? 0);
    }

    public function isAvailable(float $amount = 0): bool
    {
        return $this->is_active && $this->availableQuantity() >= max($amount, 0.01);
    }

    public function unitLabel(): string
    {
        return $this->unit === 'piece' ? 'pc' : 'g';
    }

    /** "per 100 g" / "per piece". */
    public function baseLabel(): string
    {
        return $this->unit === 'piece'
            ? ($this->base_amount == 1 ? 'per piece' : 'per '.rtrim(rtrim(number_format($this->base_amount, 2), '0'), '.').' pcs')
            : 'per '.rtrim(rtrim(number_format($this->base_amount, 2), '0'), '.').' g';
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return str_starts_with($this->image_path, 'http') ? $this->image_path : Storage::disk('public')->url($this->image_path);
    }
}
