<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Models\Meal;
use App\Models\MealCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Nutrition values are per 100 g of the prepared ingredient (cooked where it
 * applies), from standard food-composition tables; eggs are per piece.
 * Prices are MAD per 100 g (or per piece).
 */
class CatalogSeeder extends Seeder
{
    // category => [name, unit, gramsPerPiece, priceMad, kcal, protein, carbs, fat, default, min, max, step, stock, lowAt, description]
    public const INGREDIENTS = [
        'Proteins' => [
            ['Grilled chicken breast', 'g', null, 14, 165, 31, 0, 3.6, 150, 80, 350, 10, 25000, 3000, 'Free-range chicken breast, marinated in lemon and herbs, grilled.'],
            ['Lean beef kofta', 'g', null, 18, 217, 26, 0, 12, 150, 80, 300, 10, 15000, 2000, 'Lean minced beef (5% fat) with parsley, cumin and paprika.'],
            ['Salmon fillet', 'g', null, 30, 206, 22, 0, 12, 150, 80, 300, 10, 10000, 1500, 'Oven-roasted Atlantic salmon, rich in omega-3.'],
            ['Seared tuna steak', 'g', null, 24, 130, 29, 0, 1.3, 150, 80, 300, 10, 8000, 1500, 'Yellowfin tuna, seared medium.'],
            ['Turkey breast', 'g', null, 16, 135, 30, 0, 1, 150, 80, 300, 10, 12000, 2000, 'Slow-roasted turkey breast, very lean.'],
            ['Garlic shrimp', 'g', null, 28, 99, 24, 0.2, 0.3, 150, 80, 300, 10, 8000, 1500, 'Peeled shrimp sautéed with garlic.'],
            ['Whole egg', 'piece', 50, 2.5, 72, 6.3, 0.4, 4.8, 2, 1, 6, 1, 600, 60, 'Boiled or scrambled free-range egg (about 50 g each).'],
            ['Egg whites', 'g', null, 6, 52, 11, 0.7, 0.2, 100, 50, 300, 10, 8000, 1000, 'Pure liquid egg whites, cooked.'],
            ['Firm tofu', 'g', null, 12, 144, 17, 3, 9, 150, 80, 300, 10, 8000, 1500, 'Organic firm tofu, pan-seared.'],
        ],
        'Carbs' => [
            ['Basmati rice', 'g', null, 3, 130, 2.7, 28, 0.3, 150, 50, 350, 10, 30000, 4000, 'Steamed basmati rice.'],
            ['Brown rice', 'g', null, 3.5, 112, 2.3, 24, 0.8, 150, 50, 350, 10, 25000, 4000, 'Whole-grain brown rice, more fibre.'],
            ['Quinoa', 'g', null, 7, 120, 4.4, 21, 1.9, 120, 50, 300, 10, 15000, 2500, 'Fluffy white quinoa, complete plant protein.'],
            ['Roasted sweet potato', 'g', null, 4, 90, 2, 21, 0.2, 180, 50, 350, 10, 20000, 3000, 'Oven-roasted sweet potato cubes.'],
            ['Whole-wheat pasta', 'g', null, 3.5, 124, 5.3, 26.5, 0.5, 150, 50, 350, 10, 20000, 3000, 'Whole-wheat penne, cooked al dente.'],
            ['Roasted baby potatoes', 'g', null, 3, 93, 2.5, 21, 0.1, 150, 50, 350, 10, 20000, 3000, 'Baby potatoes roasted with rosemary.'],
            ['Whole-wheat couscous', 'g', null, 3, 112, 3.8, 23, 0.2, 150, 50, 350, 10, 20000, 3000, 'Steamed whole-wheat couscous.'],
            ['Lentils', 'g', null, 3.5, 116, 9, 20, 0.4, 150, 50, 300, 10, 15000, 2500, 'Slow-cooked green lentils.'],
            ['Chickpeas', 'g', null, 3.5, 164, 8.9, 27, 2.6, 80, 40, 250, 10, 12000, 2000, 'Cooked chickpeas, lightly spiced.'],
        ],
        'Vegetables' => [
            ['Steamed broccoli', 'g', null, 5, 35, 2.4, 7.2, 0.4, 100, 30, 300, 10, 15000, 2500, 'Steamed broccoli florets.'],
            ['Baby spinach', 'g', null, 6, 23, 2.9, 3.6, 0.4, 50, 20, 200, 10, 6000, 1000, 'Fresh baby spinach leaves.'],
            ['Mixed greens', 'g', null, 5, 17, 1.5, 3, 0.2, 60, 20, 200, 10, 6000, 1000, 'Lettuce, rocket and lamb\'s lettuce.'],
            ['Cherry tomatoes', 'g', null, 5, 18, 0.9, 3.9, 0.2, 60, 20, 200, 10, 8000, 1200, 'Halved cherry tomatoes.'],
            ['Cucumber', 'g', null, 3, 15, 0.7, 3.6, 0.1, 60, 20, 200, 10, 8000, 1200, 'Crunchy diced cucumber.'],
            ['Grilled zucchini', 'g', null, 4, 17, 1.2, 3.1, 0.3, 80, 30, 250, 10, 8000, 1200, 'Char-grilled zucchini slices.'],
            ['Roasted bell peppers', 'g', null, 5, 31, 1, 6, 0.3, 80, 30, 250, 10, 8000, 1200, 'Red and yellow peppers, oven-roasted.'],
            ['Green beans', 'g', null, 5, 35, 1.9, 7.9, 0.3, 100, 30, 250, 10, 8000, 1200, 'Blanched green beans.'],
            ['Shredded carrots', 'g', null, 3, 41, 0.9, 9.6, 0.2, 60, 20, 200, 10, 8000, 1200, 'Fresh shredded carrots.'],
            ['Red onion', 'g', null, 2, 40, 1.1, 9.3, 0.1, 20, 10, 80, 5, 5000, 800, 'Thinly sliced red onion.'],
        ],
        'Healthy fats & toppings' => [
            ['Avocado', 'g', null, 12, 160, 2, 8.5, 14.7, 50, 25, 150, 5, 6000, 1000, 'Ripe Hass avocado slices.'],
            ['Feta cheese', 'g', null, 14, 264, 14, 4, 21, 30, 15, 80, 5, 4000, 600, 'Crumbled sheep-milk feta.'],
            ['Almonds', 'g', null, 25, 579, 21, 22, 50, 15, 10, 40, 5, 3000, 500, 'Toasted sliced almonds.'],
            ['Pumpkin seeds', 'g', null, 22, 559, 30, 11, 49, 15, 10, 40, 5, 3000, 500, 'Roasted pumpkin seeds.'],
            ['Extra-virgin olive oil', 'g', null, 10, 884, 0, 0, 100, 5, 5, 20, 5, 5000, 800, 'Moroccan extra-virgin olive oil drizzle.'],
        ],
        'Sauces' => [
            ['Hummus', 'g', null, 8, 166, 7.9, 14.3, 9.6, 40, 20, 120, 10, 5000, 800, 'Chickpea and tahini hummus.'],
            ['Greek yogurt sauce', 'g', null, 7, 73, 10, 3.9, 2, 50, 20, 120, 10, 5000, 800, 'Greek yogurt with garlic, mint and lemon.'],
            ['Chermoula', 'g', null, 9, 210, 1.5, 5, 21, 20, 10, 60, 5, 3000, 500, 'Moroccan herb sauce: coriander, parsley, cumin, lemon, olive oil.'],
        ],
    ];

    // name => [category, description, featured, standardPlan, recipe [ingredient => amount]]
    public const MEALS = [
        'Classic Chicken & Rice Bowl' => ['Bowls', 'Grilled chicken, basmati rice and steamed broccoli with a drizzle of olive oil. The balanced everyday classic.', true, true,
            ['Grilled chicken breast' => 180, 'Basmati rice' => 150, 'Steamed broccoli' => 100, 'Extra-virgin olive oil' => 5]],
        'Salmon Quinoa Power Bowl' => ['Bowls', 'Roasted salmon on quinoa with spinach, avocado and cherry tomatoes. Omega-3 rich.', true, true,
            ['Salmon fillet' => 150, 'Quinoa' => 120, 'Baby spinach' => 50, 'Avocado' => 50, 'Cherry tomatoes' => 50]],
        'Lean Beef Kofta Plate' => ['Plates', 'Spiced beef kofta with whole-wheat couscous, tomato-cucumber salad and yogurt sauce.', false, true,
            ['Lean beef kofta' => 160, 'Whole-wheat couscous' => 150, 'Cherry tomatoes' => 60, 'Cucumber' => 60, 'Greek yogurt sauce' => 50]],
        'Tuna & Sweet Potato Plate' => ['Plates', 'Seared tuna with roasted sweet potato and green beans.', false, false,
            ['Seared tuna steak' => 150, 'Roasted sweet potato' => 200, 'Green beans' => 100, 'Extra-virgin olive oil' => 5]],
        'Turkey Pesto-free Pasta' => ['Plates', 'Roast turkey, whole-wheat penne, grilled zucchini and roasted peppers.', false, true,
            ['Turkey breast' => 150, 'Whole-wheat pasta' => 150, 'Roasted bell peppers' => 80, 'Grilled zucchini' => 80, 'Extra-virgin olive oil' => 5]],
        'Mediterranean Shrimp Bowl' => ['Bowls', 'Garlic shrimp on brown rice with cucumber, tomatoes, red onion and feta.', false, false,
            ['Garlic shrimp' => 160, 'Brown rice' => 150, 'Cucumber' => 60, 'Cherry tomatoes' => 60, 'Red onion' => 15, 'Feta cheese' => 30]],
        'Keto Chicken Avocado Salad' => ['Salads', 'Grilled chicken, avocado, greens, tomatoes and toasted almonds. Low carb.', true, true,
            ['Grilled chicken breast' => 160, 'Mixed greens' => 80, 'Avocado' => 80, 'Cherry tomatoes' => 60, 'Almonds' => 15, 'Extra-virgin olive oil' => 5]],
        'Protein Breakfast Plate' => ['Plates', 'Eggs and egg whites with spinach, roasted baby potatoes and avocado.', false, false,
            ['Whole egg' => 2, 'Egg whites' => 100, 'Baby spinach' => 60, 'Roasted baby potatoes' => 150, 'Avocado' => 40]],
        'Tofu Buddha Bowl' => ['Bowls', 'Seared tofu, quinoa, chickpeas, carrots and spinach with hummus. Vegetarian.', false, true,
            ['Firm tofu' => 160, 'Quinoa' => 100, 'Chickpeas' => 60, 'Shredded carrots' => 60, 'Baby spinach' => 40, 'Hummus' => 40]],
        'Lentil & Roasted Veggie Plate' => ['Plates', 'Green lentils with brown rice, zucchini, peppers and yogurt sauce. Vegetarian.', false, false,
            ['Lentils' => 180, 'Brown rice' => 100, 'Grilled zucchini' => 80, 'Roasted bell peppers' => 80, 'Greek yogurt sauce' => 50]],
        'Athlete Bulk Plate' => ['Plates', 'Big portion of chicken and rice with broccoli and almonds for heavy training days.', true, false,
            ['Grilled chicken breast' => 250, 'Basmati rice' => 250, 'Steamed broccoli' => 100, 'Almonds' => 20, 'Extra-virgin olive oil' => 10]],
        'Low-carb Salmon & Greens' => ['Salads', 'Salmon with green beans, broccoli and greens, finished with chermoula.', false, true,
            ['Salmon fillet' => 170, 'Green beans' => 120, 'Steamed broccoli' => 100, 'Mixed greens' => 50, 'Chermoula' => 15]],
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::INGREDIENTS as $catName => $rows) {
            $cat = IngredientCategory::query()->updateOrCreate(['slug' => Str::slug($catName)], ['name' => $catName, 'sort_order' => $sort++]);
            foreach ($rows as $i => [$name, $unit, $gpp, $price, $kcal, $p, $c, $f, $def, $min, $max, $step, $stock, $low, $desc]) {
                $ing = Ingredient::query()->updateOrCreate(['slug' => Str::slug($name)], [
                    'ingredient_category_id' => $cat->id,
                    'name' => $name,
                    'description' => $desc,
                    'unit' => $unit,
                    'base_amount' => $unit === 'piece' ? 1 : 100,
                    'grams_per_piece' => $gpp,
                    'price_cents' => (int) round($price * 100),
                    'calories' => $kcal, 'protein' => $p, 'carbs' => $c, 'fat' => $f,
                    'default_amount' => $def, 'min_amount' => $min, 'max_amount' => $max, 'step' => $step,
                    'is_active' => true,
                    'sort_order' => $i,
                ]);
                $ing->stock()->updateOrCreate([], ['quantity' => $stock, 'low_stock_threshold' => $low]);
            }
        }

        $ids = Ingredient::query()->pluck('id', 'name');
        $catSort = ['Bowls' => 0, 'Plates' => 1, 'Salads' => 2];
        $i = 0;
        foreach (self::MEALS as $name => [$catName, $desc, $featured, $standard, $recipe]) {
            $cat = MealCategory::query()->updateOrCreate(['slug' => Str::slug($catName)], ['name' => $catName, 'sort_order' => $catSort[$catName]]);
            $meal = Meal::query()->updateOrCreate(['slug' => Str::slug($name)], [
                'meal_category_id' => $cat->id,
                'name' => $name,
                'description' => $desc,
                'price_adjustment_cents' => 1500,
                'is_active' => true,
                'is_featured' => $featured,
                'in_standard_plan' => $standard,
                'sort_order' => $i++,
            ]);
            $meal->ingredients()->sync(collect($recipe)->mapWithKeys(fn ($amount, $ing) => [$ids[$ing] => ['amount' => $amount]])->all());
        }
    }
}
