<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Models\Meal;
use App\Models\MealCategory;
use App\Models\MealPackage;
use Illuminate\Database\Seeder;

/** Adds the French and Arabic texts of the seeded catalogue. Safe to run again. */
class TranslationSeeder extends Seeder
{
    public function run(): void
    {
        $data = require __DIR__.'/data/translations.php';
        $simple = [Ingredient::class => 'ingredients', IngredientCategory::class => 'ingredient_categories', MealCategory::class => 'meal_categories'];
        foreach ($simple as $model => $key) {
            foreach ($data[$key] as $en => $names) {
                $row = $model::query()->where('name', $en)->first();
                if ($row) {
                    foreach ($names as $locale => $name) {
                        $row->setTranslation($locale, 'name', $name);
                    }
                    $row->saveQuietly();
                }
            }
        }
        foreach ([Meal::class => 'meals', MealPackage::class => 'packages'] as $model => $key) {
            foreach ($data[$key] as $en => $locales) {
                $row = $model::query()->where('name', $en)->first();
                if ($row) {
                    foreach ($locales as $locale => $fields) {
                        foreach ($fields as $field => $value) {
                            $row->setTranslation($locale, $field, $value);
                        }
                    }
                    $row->saveQuietly();
                }
            }
        }
    }
}
