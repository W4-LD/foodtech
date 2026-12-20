<?php

namespace App\Services\Chatbot;

use App\Enums\PackageType;
use App\Exceptions\BusinessRuleException;
use App\Models\Meal;
use App\Models\MealPackage;
use App\Services\Subscriptions\DailyMenuService;
use Carbon\Carbon;

/**
 * Builds a weekly or monthly meal plan from the real FoodTech packs and menu.
 * Each meal is a real menu meal with grams tuned (within each ingredient's
 * allowed range) to the per-meal targets; the Standard pack keeps the chef's
 * recipes and only chooses among that day's three options.
 */
class PlanBuilder
{
    public function __construct(private readonly MealRecommender $recommender, private readonly DailyMenuService $dailyMenu) {}

    /**
     * @param  array{package_type?: string, period?: string, meals_per_day?: int, calories?: ?int, protein?: ?int, carbs?: ?int, fat?: ?int, vegetarian?: bool, exclude_ingredient_ids?: list<int>, preferred_proteins?: list<string>, start_date?: ?string}  $o
     */
    public function build(array $o): array
    {
        $type = PackageType::tryFrom($o['package_type'] ?? 'customize') ?? PackageType::Customize;
        $package = MealPackage::query()->where('type', $type->value)->where('is_active', true)->first();
        if (! $package) {
            throw new BusinessRuleException(__('This package is not available right now.'));
        }
        $perDay = max(1, min(2, (int) ($o['meals_per_day'] ?? 2)));
        $mealsTotal = ($o['period'] ?? 'week') === 'month' ? $package->meals_count : 7 * $perDay;
        $days = (int) ceil($mealsTotal / $perDay);
        $start = isset($o['start_date']) ? Carbon::parse($o['start_date']) : today()->addDay();

        $c = new Criteria(
            targetCalories: isset($o['calories']) ? (int) $o['calories'] : null,
            minProtein: isset($o['protein']) ? (int) $o['protein'] : null,
            maxCarbs: isset($o['carbs']) ? (int) $o['carbs'] : null,
            maxFat: isset($o['fat']) ? (int) $o['fat'] : null,
            preferredProteins: $o['preferred_proteins'] ?? [],
            excludedIngredientIds: array_map('intval', $o['exclude_ingredient_ids'] ?? []),
            vegetarian: (bool) ($o['vegetarian'] ?? false),
        );
        $tune = $type !== PackageType::Standard;
        $pool = $type === PackageType::Standard ? null : Meal::query()->active()->with(['ingredients.stock', 'ingredients.category'])->get();
        $ranked = $pool ? $this->recommender->rank($c, $pool, $tune) : null;
        if ($ranked === []) {
            throw new BusinessRuleException(__('No meal on the menu fits these needs right now.'));
        }

        $used = [];
        $planDays = [];
        $count = 0;
        $sum = ['calories' => 0, 'protein' => 0, 'carbs' => 0, 'fat' => 0];
        for ($d = 0; $d < $days && $count < $mealsTotal; $d++) {
            $date = $start->copy()->addDays($d);
            $options = $ranked ?? $this->recommender->rank($c, $this->dailyMenu->optionsFor($date), false);
            if ($options === []) {
                continue;
            }
            $meals = [];
            $today = [];
            foreach ($perDay === 2 ? ['lunch', 'dinner'] : ['lunch'] as $slot) {
                if ($count >= $mealsTotal) {
                    break;
                }
                // Best fit, with a penalty for meals used often or already today (variety).
                $pick = collect($options)->sortBy(fn ($r) => $r['score'] + 12 * ($used[$r['meal_id']] ?? 0) + (in_array($r['meal_id'], $today, true) ? 1000 : 0))->first();
                $used[$pick['meal_id']] = ($used[$pick['meal_id']] ?? 0) + 1;
                $today[] = $pick['meal_id'];
                $meals[] = ['slot' => $slot] + $pick;
                foreach ($sum as $k => $_) {
                    $sum[$k] += $pick['totals'][$k];
                }
                $count++;
            }
            $planDays[] = [
                'day' => $d + 1,
                'date' => $date->toDateString(),
                'meals' => $meals,
                'totals' => collect(['calories', 'protein', 'carbs', 'fat'])->mapWithKeys(fn ($k) => [$k => round(collect($meals)->sum(fn ($m) => $m['totals'][$k]), 1)])->all(),
            ];
        }

        return [
            'package' => ['id' => $package->id, 'type' => $type->value, 'name' => $package->localized('name'), 'price_cents' => $package->price_cents,
                'meals_count' => $package->meals_count, 'price_per_meal_cents' => $package->pricePerMealCents(), 'duration_days' => $package->duration_days],
            'period' => ($o['period'] ?? 'week') === 'month' ? 'month' : 'week',
            'meals_per_day' => $perDay,
            'meals' => $count,
            'targets_per_meal' => array_filter(['calories' => $c->targetCalories, 'protein' => $c->minProtein, 'carbs' => $c->maxCarbs, 'fat' => $c->maxFat]),
            'average_per_meal' => $count ? array_map(fn ($v) => round($v / $count, 1), $sum) : $sum,
            'days' => $planDays,
            'distinct_meals' => count($used),
            'tuned' => $tune,
        ];
    }
}
