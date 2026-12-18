<?php

namespace App\Services\Nutrition;

/** Price and nutrition of one ingredient at a given amount. */
final class LineTotals
{
    public function __construct(
        public readonly int $ingredientId,
        public readonly string $name,
        public readonly string $unit,
        public readonly float $amount,
        public readonly int $priceCents,
        public readonly float $calories,
        public readonly float $protein,
        public readonly float $carbs,
        public readonly float $fat,
        public readonly float $weightG,
    ) {}

    public function toArray(): array
    {
        return [
            'ingredient_id' => $this->ingredientId,
            'name' => $this->name,
            'unit' => $this->unit,
            'amount' => $this->amount,
            'price_cents' => $this->priceCents,
            'calories' => $this->calories,
            'protein' => $this->protein,
            'carbs' => $this->carbs,
            'fat' => $this->fat,
            'weight_g' => $this->weightG,
        ];
    }
}
