<?php

namespace App\Services\Chatbot;

use App\Models\Ingredient;
use App\Models\Meal;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\PlateTotals;
use Illuminate\Support\Collection;

/**
 * Recommends REAL meals from the database. For each menu meal it can tune the
 * grams (within each ingredient's allowed range) to get closer to the
 * customer's targets, then ranks meals by how well they fit.
 */
class MealRecommender
{
    private const MEAT_WORDS = '/chicken|beef|kofta|kefta|salmon|tuna|fish|turkey|shrimp|lamb|steak/i';

    public function __construct(private readonly NutritionCalculator $calc) {}

    /** @return list<array> best first */
    public function recommend(Criteria $c, int $limit = 3): array
    {
        return array_slice($this->rank($c), 0, $limit);
    }

    /**
     * Every eligible meal, tuned to the criteria and ranked (best first).
     *
     * @param  Collection<int, Meal>|null  $meals  defaults to all active meals
     * @param  bool  $tune  false keeps the chef's recipe (Standard plan)
     * @return list<array>
     */
    public function rank(Criteria $c, ?Collection $meals = null, bool $tune = true): array
    {
        $meals ??= Meal::query()->active()->with(['ingredients.stock', 'ingredients.category'])->get();
        $results = [];
        foreach ($meals as $meal) {
            if ($r = $this->evaluate($meal, $c, $tune)) {
                $results[] = $r;
            }
        }
        usort($results, fn ($a, $b) => $a['score'] <=> $b['score']);

        return array_map(fn ($r) => $this->present($r, $c), $results);
    }

    /** One meal tuned to the criteria, or null if it is excluded or out of stock. */
    public function fit(Meal $meal, Criteria $c, bool $tune = true): ?array
    {
        $meal->loadMissing(['ingredients.stock', 'ingredients.category']);
        $r = $this->evaluate($meal, $c, $tune);

        return $r ? $this->present($r, $c) : null;
    }

    private function evaluate(Meal $meal, Criteria $c, bool $tune): ?array
    {
        if ($meal->ingredients->isEmpty()) {
            return null;
        }
        if (array_intersect($meal->ingredients->pluck('id')->all(), $c->excludedIngredientIds)) {
            return null;
        }
        if ($c->vegetarian && $meal->ingredients->contains(fn ($i) => preg_match(self::MEAT_WORDS, $i->name))) {
            return null;
        }
        $original = $meal->ingredients->mapWithKeys(fn ($i) => [$i->id => (float) $i->pivot->amount])->all();
        $amounts = $tune ? $this->tune($meal->ingredients->keyBy('id'), $original, $c) : $original;
        $totals = $this->totals($meal->ingredients->keyBy('id'), $amounts, $meal->price_adjustment_cents);
        if (! $this->inStock($meal->ingredients->keyBy('id'), $amounts)) {
            return null;
        }

        return [
            'score' => $this->score($meal, $totals, $c),
            'meal' => $meal,
            'amounts' => $amounts,
            'totals' => $totals,
            'tuned' => $amounts != $original,
        ];
    }

    /** @param  Collection<int, Ingredient>  $ings */
    private function tune(Collection $ings, array $amounts, Criteria $c): array
    {
        if ($c->targetCalories) {
            $cal = $this->totals($ings, $amounts)->calories;
            if ($cal > 0) {
                $f = max(0.6, min(1.6, $c->targetCalories / $cal));
                foreach ($amounts as $id => $a) {
                    $amounts[$id] = $this->clamp($ings[$id], $a * $f);
                }
            }
        }

        if ($c->minProtein) {
            $t = $this->totals($ings, $amounts);
            if ($t->protein < $c->minProtein) {
                $source = $ings->filter(fn ($i) => $i->protein > 0)->sortByDesc(fn ($i) => $i->protein / max(1, $i->calories))->first();
                if ($source) {
                    $perUnit = $source->protein / $source->base_amount;
                    $amounts[$source->id] = $this->clamp($source, $amounts[$source->id] + ($c->minProtein - $t->protein) / max(0.0001, $perUnit), up: true);
                }
            }
        }

        if ($c->maxCarbs !== null) {
            $t = $this->totals($ings, $amounts);
            $excess = $t->carbs - $c->maxCarbs;
            foreach ($ings->sortByDesc('carbs') as $i) {
                if ($excess <= 0 || $i->carbs <= 0) {
                    break;
                }
                $perUnit = $i->carbs / $i->base_amount;
                $new = $this->clamp($i, $amounts[$i->id] - $excess / $perUnit);
                $excess -= ($amounts[$i->id] - $new) * $perUnit;
                $amounts[$i->id] = $new;
            }
        }

        // Cutting carbs can leave the plate short of the calorie target: top it up
        // with the low-carb ingredients (protein, vegetables, fats) instead.
        if ($c->targetCalories && $c->maxCarbs !== null) {
            $t = $this->totals($ings, $amounts);
            $lowCarb = $ings->filter(fn ($i) => $i->carbs / max(1, $i->base_amount) * 100 < 10 || $i->unit === 'piece');
            $lowCal = $lowCarb->sum(fn ($i) => $this->calc->line($i, $amounts[$i->id])->calories);
            if ($t->calories < $c->targetCalories * 0.92 && $lowCal > 0) {
                $f = min(1.8, 1 + ($c->targetCalories - $t->calories) / $lowCal);
                foreach ($lowCarb as $i) {
                    $amounts[$i->id] = $this->clamp($i, $amounts[$i->id] * $f);
                }
            }
        }

        // If adding protein overshot the calorie target, trim the non-protein side once.
        if ($c->targetCalories) {
            $t = $this->totals($ings, $amounts);
            if ($t->calories > $c->targetCalories * 1.08) {
                $proteinId = $ings->sortByDesc(fn ($i) => $i->protein / max(1, $i->calories))->first()?->id;
                $others = $t->calories - $this->calc->line($ings[$proteinId], $amounts[$proteinId])->calories;
                if ($others > 0) {
                    $f = max(0.5, ($c->targetCalories - ($t->calories - $others)) / $others);
                    foreach ($amounts as $id => $a) {
                        if ($id !== $proteinId) {
                            $amounts[$id] = $this->clamp($ings[$id], $a * $f);
                        }
                    }
                }
            }
        }

        return $amounts;
    }

    private function clamp(Ingredient $i, float $amount, bool $up = false): float
    {
        $step = max(0.01, $i->step);
        $rounded = ($up ? ceil($amount / $step) : round($amount / $step)) * $step;

        return round(max($i->min_amount, min($i->max_amount, $rounded)), 2);
    }

    private function totals(Collection $ings, array $amounts, int $adjust = 0): PlateTotals
    {
        return $this->calc->forLines(collect($amounts)->map(fn ($a, $id) => ['ingredient' => $ings[$id], 'amount' => $a])->values(), $adjust);
    }

    private function inStock(Collection $ings, array $amounts): bool
    {
        foreach ($amounts as $id => $a) {
            if (! $ings[$id]->isAvailable($a)) {
                return false;
            }
        }

        return true;
    }

    private function score(Meal $meal, PlateTotals $t, Criteria $c): float
    {
        $s = 0.0;
        if ($c->targetCalories) {
            $s += abs($t->calories - $c->targetCalories) / $c->targetCalories * 100;
        }
        if ($c->minProtein) {
            $s += max(0, $c->minProtein - $t->protein) * 3;
        }
        if ($c->maxCarbs !== null) {
            $s += max(0, $t->carbs - $c->maxCarbs) * 2;
        }
        if ($c->maxFat !== null) {
            $s += max(0, $t->fat - $c->maxFat) * 2;
        }
        if ($c->maxPriceCents) {
            $s += max(0, $t->priceCents - $c->maxPriceCents) / 100 * 2;
        }
        if ($c->preferredProteins) {
            $s += $this->matchesProtein($meal, $c) ? -25 : 15;
        }
        if (! $c->hasNutritionTarget()) {
            $s -= $meal->is_featured ? 5 : 0;
        }

        return $s;
    }

    private function matchesProtein(Meal $meal, Criteria $c): bool
    {
        foreach ($c->preferredProteins as $p) {
            $words = RuleBasedParser::PROTEIN_WORDS[$p] ?? [$p];
            foreach ($meal->ingredients as $i) {
                foreach ($words as $w) {
                    if (stripos($i->name, $w) !== false) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function present(array $r, Criteria $c): array
    {
        /** @var Meal $meal */
        $meal = $r['meal'];
        /** @var PlateTotals $t */
        $t = $r['totals'];
        $checks = [];
        if ($c->targetCalories) {
            $checks[] = ['ok' => abs($t->calories - $c->targetCalories) <= $c->targetCalories * 0.1, 'text' => __(':value kcal (target :target)', ['value' => round($t->calories), 'target' => $c->targetCalories])];
        }
        if ($c->minProtein) {
            $checks[] = ['ok' => $t->protein >= $c->minProtein, 'text' => __(':value g protein (min :target g)', ['value' => round($t->protein), 'target' => $c->minProtein])];
        }
        if ($c->maxCarbs !== null) {
            $checks[] = ['ok' => $t->carbs <= $c->maxCarbs, 'text' => __(':value g carbs (max :target g)', ['value' => round($t->carbs), 'target' => $c->maxCarbs])];
        }
        if ($c->maxFat !== null) {
            $checks[] = ['ok' => $t->fat <= $c->maxFat, 'text' => __(':value g fat (max :target g)', ['value' => round($t->fat), 'target' => $c->maxFat])];
        }
        if ($c->maxPriceCents) {
            $checks[] = ['ok' => $t->priceCents <= $c->maxPriceCents, 'text' => __(':value (budget :target)', ['value' => money($t->priceCents), 'target' => money($c->maxPriceCents)])];
        }
        if ($c->preferredProteins) {
            $checks[] = ['ok' => $this->matchesProtein($meal, $c), 'text' => __('Contains :items', ['items' => implode(' / ', array_map(fn ($x) => mb_strtolower(__(ucfirst($x))), $c->preferredProteins))])];
        }

        return [
            'meal_id' => $meal->id,
            'score' => round($r['score'], 2),
            'name' => $meal->localized('name'),
            'description' => $meal->localized('description'),
            'image_url' => $meal->imageUrl(),
            'tuned' => $r['tuned'],
            'ingredients' => collect($t->lines)->map(fn ($l) => [
                'ingredient_id' => $l->ingredientId, 'name' => $meal->ingredients->firstWhere('id', $l->ingredientId)?->localized('name') ?? $l->name,
                'amount' => $l->amount, 'unit' => $l->unit,
                'calories' => $l->calories, 'protein' => $l->protein, 'carbs' => $l->carbs, 'fat' => $l->fat,
            ])->values()->all(),
            'totals' => ['price_cents' => $t->priceCents, 'calories' => $t->calories, 'protein' => $t->protein, 'carbs' => $t->carbs, 'fat' => $t->fat, 'weight_g' => $t->weightG],
            'checks' => $checks,
            'all_met' => collect($checks)->every('ok'),
        ];
    }
}
