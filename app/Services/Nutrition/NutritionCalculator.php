<?php

namespace App\Services\Nutrition;

use App\Models\Ingredient;

/**
 * All price and nutrition math. Every value is derived from the ingredient's
 * values per base amount (per 100 g, or per piece):
 *
 *   value(amount) = value_per_base × amount / base_amount
 *
 * Example: chicken breast 165 kcal / 31 g protein / 35.00 MAD per 100 g,
 * at 150 g → 247.5 kcal, 46.5 g protein, 52.50 MAD.
 */
class NutritionCalculator
{
    public function line(Ingredient $ingredient, float $amount): LineTotals
    {
        $factor = $ingredient->base_amount > 0 ? $amount / $ingredient->base_amount : 0;
        $weight = $ingredient->unit === 'piece'
            ? $amount * (float) ($ingredient->grams_per_piece ?? 0)
            : $amount;

        return new LineTotals(
            ingredientId: $ingredient->id,
            name: $ingredient->name,
            unit: $ingredient->unit,
            amount: round($amount, 2),
            priceCents: (int) round($ingredient->price_cents * $factor),
            calories: round($ingredient->calories * $factor, 1),
            protein: round($ingredient->protein * $factor, 1),
            carbs: round($ingredient->carbs * $factor, 1),
            fat: round($ingredient->fat * $factor, 1),
            weightG: round($weight, 1),
        );
    }

    /**
     * @param  iterable<array{ingredient: Ingredient, amount: float}>  $lines
     * @param  int  $adjustmentCents  fixed plate fee or meal price adjustment
     */
    public function forLines(iterable $lines, int $adjustmentCents = 0): PlateTotals
    {
        $out = [];
        $price = $adjustmentCents;
        $cal = $pro = $carb = $fat = $w = 0.0;

        foreach ($lines as $l) {
            if ($l['amount'] <= 0) {
                continue;
            }
            $line = $this->line($l['ingredient'], (float) $l['amount']);
            $out[] = $line;
            $price += $line->priceCents;
            $cal += $line->calories;
            $pro += $line->protein;
            $carb += $line->carbs;
            $fat += $line->fat;
            $w += $line->weightG;
        }

        return new PlateTotals($out, max(0, $price), round($cal, 1), round($pro, 1), round($carb, 1), round($fat, 1), round($w, 1));
    }
}
