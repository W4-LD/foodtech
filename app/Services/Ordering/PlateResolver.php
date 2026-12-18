<?php

namespace App\Services\Ordering;

use App\Exceptions\BusinessRuleException;
use App\Models\Ingredient;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\PlateTotals;
use Illuminate\Support\Collection;

/**
 * Turns a recipe ([{ingredient_id, amount}]) into validated, priced plate totals
 * using live catalog data. The single entry point for cart, checkout,
 * subscriptions and the chatbot, so every screen shows the same numbers.
 */
class PlateResolver
{
    public const MAX_INGREDIENTS = 15;

    public function __construct(private readonly NutritionCalculator $calc) {}

    /** @return Collection<int, Ingredient> keyed by id */
    public function loadIngredients(array $recipe): Collection
    {
        $ids = collect($recipe)->pluck('ingredient_id')->map(fn ($v) => (int) $v)->unique()->values();

        return Ingredient::query()->with('stock')->whereIn('id', $ids)->get()->keyBy('id');
    }

    /** Normalized recipe: ints/floats, positive amounts, one line per ingredient. */
    public function normalize(array $recipe): array
    {
        $merged = [];
        foreach ($recipe as $line) {
            $id = (int) ($line['ingredient_id'] ?? 0);
            $amount = round((float) ($line['amount'] ?? 0), 2);
            if ($id > 0 && $amount > 0) {
                $merged[$id] = ($merged[$id] ?? 0) + $amount;
            }
        }

        return collect($merged)->map(fn ($a, $id) => ['ingredient_id' => (int) $id, 'amount' => (float) $a])->values()->all();
    }

    /**
     * @param  bool  $strict  enforce active + min/max amounts (checkout); false for previews
     */
    public function resolve(array $recipe, int $adjustmentCents = 0, bool $strict = true, ?Collection $ingredients = null): PlateTotals
    {
        $recipe = $this->normalize($recipe);
        if ($strict && count($recipe) === 0) {
            throw new BusinessRuleException('Add at least one ingredient to each plate.');
        }
        if (count($recipe) > self::MAX_INGREDIENTS) {
            throw new BusinessRuleException('A plate can contain at most '.self::MAX_INGREDIENTS.' ingredients.');
        }

        $ingredients ??= $this->loadIngredients($recipe);
        $lines = [];
        foreach ($recipe as $line) {
            $ing = $ingredients->get($line['ingredient_id']);
            if (! $ing) {
                throw new BusinessRuleException('One of the ingredients no longer exists.');
            }
            if ($strict) {
                if (! $ing->is_active) {
                    throw new BusinessRuleException("{$ing->name} is not on the menu right now.");
                }
                if ($line['amount'] < $ing->min_amount || $line['amount'] > $ing->max_amount) {
                    $u = $ing->unitLabel();
                    throw new BusinessRuleException("{$ing->name}: choose between {$this->fmt($ing->min_amount)} and {$this->fmt($ing->max_amount)} {$u}.");
                }
            }
            $lines[] = ['ingredient' => $ing, 'amount' => $line['amount']];
        }

        return $this->calc->forLines($lines, $adjustmentCents);
    }

    private function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
