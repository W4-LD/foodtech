<?php

namespace Tests\Unit;

use App\Models\Ingredient;
use App\Services\Nutrition\NutritionCalculator;
use PHPUnit\Framework\TestCase;

class NutritionCalculatorTest extends TestCase
{
    private function ing(array $a): Ingredient
    {
        $i = new Ingredient;
        $i->forceFill($a + ['id' => 1, 'name' => 'X', 'grams_per_piece' => null]);

        return $i;
    }

    public function test_values_are_scaled_per_100_g(): void
    {
        $chicken = $this->ing(['unit' => 'g', 'base_amount' => 100, 'price_cents' => 1400, 'calories' => 165, 'protein' => 31, 'carbs' => 0, 'fat' => 3.6]);
        $l = (new NutritionCalculator)->line($chicken, 180);

        $this->assertSame(2520, $l->priceCents);          // 14 MAD × 1.8
        $this->assertEqualsWithDelta(297, $l->calories, 0.01);
        $this->assertEqualsWithDelta(55.8, $l->protein, 0.01);
        $this->assertEqualsWithDelta(6.48, $l->fat, 0.05);
        $this->assertEqualsWithDelta(180, $l->weightG, 0.01);
    }

    public function test_values_are_scaled_per_piece(): void
    {
        $egg = $this->ing(['unit' => 'piece', 'base_amount' => 1, 'grams_per_piece' => 50, 'price_cents' => 250, 'calories' => 72, 'protein' => 6.3, 'carbs' => 0.4, 'fat' => 4.8]);
        $l = (new NutritionCalculator)->line($egg, 3);

        $this->assertSame(750, $l->priceCents);
        $this->assertEqualsWithDelta(216, $l->calories, 0.01);
        $this->assertEqualsWithDelta(150, $l->weightG, 0.01);
    }

    public function test_plate_totals_add_lines_and_adjustment(): void
    {
        $a = $this->ing(['id' => 1, 'unit' => 'g', 'base_amount' => 100, 'price_cents' => 300, 'calories' => 130, 'protein' => 2.7, 'carbs' => 28, 'fat' => 0.3]);
        $b = $this->ing(['id' => 2, 'unit' => 'g', 'base_amount' => 100, 'price_cents' => 500, 'calories' => 35, 'protein' => 2.4, 'carbs' => 7.2, 'fat' => 0.4]);
        $t = (new NutritionCalculator)->forLines([['ingredient' => $a, 'amount' => 150], ['ingredient' => $b, 'amount' => 100]], 1500);

        $this->assertSame(450 + 500 + 1500, $t->priceCents);
        $this->assertEqualsWithDelta(195 + 35, $t->calories, 0.01);
        $this->assertEqualsWithDelta(42 + 7.2, $t->carbs, 0.01);
        $this->assertCount(2, $t->lines);
    }
}
