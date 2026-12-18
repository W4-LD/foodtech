<?php

namespace Database\Seeders;

use App\Models\MealPackage;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            ['type' => 'standard', 'name' => "Chef's Daily Choice", 'tagline' => 'Three chef-designed meals each day — just pick one.',
                'description' => 'The simplest way to eat well. Every day our chefs offer three balanced meals; you choose one per delivery (or we pick the first for you).',
                'price_cents' => 159000, 'features' => ['3 new options every day', 'Balanced macros on every plate', 'Choose up to the day before', 'We auto-select if you forget', 'Full nutrition shown'],
                'customization' => 'Choose 1 of 3 daily meals. Recipes are fixed.', 'sort_order' => 0],
            ['type' => 'customize', 'name' => 'Customize Plan', 'tagline' => 'Your days, your menu, your portions.',
                'description' => 'Pick your delivery days and lunch or dinner, choose any meal from the menu for each slot, then adjust ingredients and grams.',
                'price_cents' => 189000, 'features' => ['Choose your delivery days', 'Any meal from the full menu', 'Swap ingredients and adjust grams', 'Save favourites and reuse them', 'Edit until the day before'],
                'customization' => 'Any menu meal; ingredients and grams adjustable within healthy limits.', 'sort_order' => 1],
            ['type' => 'athlete', 'name' => 'Athlete Performance', 'tagline' => 'Build every plate gram by gram.',
                'description' => 'Full ingredient-level control for training goals. Build each meal from scratch with live calories and macros, and track them against your targets.',
                'price_cents' => 229000, 'features' => ['Build plates from any ingredients', 'Gram-level portions', 'Live calories, protein, carbs and fat', 'Targets from your nutrition goals', 'Bigger protein portions allowed'],
                'customization' => 'Complete freedom: any ingredients, any amounts within each ingredient\'s range.', 'sort_order' => 2],
        ];
        foreach ($packages as $p) {
            MealPackage::query()->updateOrCreate(['type' => $p['type']], $p + [
                'meals_count' => 30,
                'duration_days' => 45,
                'delivery_conditions' => 'Free delivery to your saved address (Casablanca). Lunch 12:00–14:00 or dinner 19:00–21:00. Change any meal until midnight before its delivery day. Use all 30 meals within 45 days.',
                'is_active' => true,
            ]);
        }
    }
}
