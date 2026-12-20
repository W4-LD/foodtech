<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\PlateTotals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Meal extends Model
{
    use HasTranslations;

    protected $fillable = ['translations',
        'meal_category_id', 'name', 'slug', 'description', 'image_path', 'price_adjustment_cents',
        'is_active', 'is_featured', 'in_standard_plan', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_adjustment_cents' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'in_standard_plan' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MealCategory::class, 'meal_category_id');
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'meal_ingredients')->withPivot('amount');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Recipe as [{ingredient_id, amount}], the format every builder uses. */
    public function recipe(): array
    {
        return $this->ingredients->map(fn (Ingredient $i) => [
            'ingredient_id' => $i->id,
            'amount' => (float) $i->pivot->amount,
        ])->values()->all();
    }

    public function totals(): PlateTotals
    {
        return app(NutritionCalculator::class)->forLines(
            $this->ingredients->map(fn (Ingredient $i) => ['ingredient' => $i, 'amount' => (float) $i->pivot->amount])->all(),
            $this->price_adjustment_cents,
        );
    }

    /** True when every ingredient is active and in stock for one plate. */
    public function isAvailable(): bool
    {
        return $this->is_active && $this->ingredients->isNotEmpty()
            && $this->ingredients->every(fn (Ingredient $i) => $i->isAvailable((float) $i->pivot->amount));
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return str_starts_with($this->image_path, 'http') ? $this->image_path : Storage::disk('public')->url($this->image_path);
    }
}
