<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealCategory extends Model
{
    use HasTranslations;

    protected $fillable = ['translations', 'name', 'slug', 'sort_order'];

    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class);
    }
}
