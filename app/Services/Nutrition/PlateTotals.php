<?php

namespace App\Services\Nutrition;

/** Totals for one plate (one unit of a meal). */
final class PlateTotals
{
    /** @param  list<LineTotals>  $lines */
    public function __construct(
        public readonly array $lines,
        public readonly int $priceCents,
        public readonly float $calories,
        public readonly float $protein,
        public readonly float $carbs,
        public readonly float $fat,
        public readonly float $weightG,
    ) {}

    public static function empty(): self
    {
        return new self([], 0, 0, 0, 0, 0, 0);
    }

    /** Totals for $quantity identical plates. */
    public function times(int $quantity): self
    {
        return new self(
            $this->lines,
            $this->priceCents * $quantity,
            round($this->calories * $quantity, 1),
            round($this->protein * $quantity, 1),
            round($this->carbs * $quantity, 1),
            round($this->fat * $quantity, 1),
            round($this->weightG * $quantity, 1),
        );
    }

    /** @param  list<self>  $plates */
    public static function sum(array $plates): self
    {
        $t = self::empty();
        foreach ($plates as $p) {
            $t = new self(
                [],
                $t->priceCents + $p->priceCents,
                round($t->calories + $p->calories, 1),
                round($t->protein + $p->protein, 1),
                round($t->carbs + $p->carbs, 1),
                round($t->fat + $p->fat, 1),
                round($t->weightG + $p->weightG, 1),
            );
        }

        return $t;
    }

    /** Share of calories from each macro (protein/carbs 4 kcal/g, fat 9 kcal/g). */
    public function macroSplit(): array
    {
        $p = $this->protein * 4;
        $c = $this->carbs * 4;
        $f = $this->fat * 9;
        $sum = $p + $c + $f;
        if ($sum <= 0) {
            return ['protein' => 0, 'carbs' => 0, 'fat' => 0];
        }

        return [
            'protein' => (int) round($p / $sum * 100),
            'carbs' => (int) round($c / $sum * 100),
            'fat' => (int) round($f / $sum * 100),
        ];
    }

    public function toArray(): array
    {
        return [
            'price_cents' => $this->priceCents,
            'calories' => $this->calories,
            'protein' => $this->protein,
            'carbs' => $this->carbs,
            'fat' => $this->fat,
            'weight_g' => $this->weightG,
            'lines' => array_map(fn (LineTotals $l) => $l->toArray(), $this->lines),
        ];
    }
}
