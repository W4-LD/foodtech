<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Enums\PackageType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealPackage extends Model
{
    use HasTranslations;

    protected $fillable = ['translations',
        'type', 'name', 'tagline', 'description', 'meals_count', 'price_cents', 'duration_days',
        'features', 'customization', 'delivery_conditions', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => PackageType::class,
            'features' => 'array',
            'is_active' => 'boolean',
            'price_cents' => 'integer',
            'meals_count' => 'integer',
            'duration_days' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function pricePerMealCents(): int
    {
        return (int) round($this->price_cents / max(1, $this->meals_count));
    }

    public function getRouteKeyName(): string
    {
        return 'type';
    }

    /** URLs use the package type ("/plans/athlete/subscribe"). */
    public function getRouteKey(): mixed
    {
        return $this->type->value;
    }
}
