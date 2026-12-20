<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IngredientCategory extends Model
{
    use HasTranslations;

    protected $fillable = ['translations', 'name', 'slug', 'sort_order'];

    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class);
    }
}
