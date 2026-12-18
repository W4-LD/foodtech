<?php

namespace App\Services\Subscriptions;

use App\Models\DailyMenuOption;
use App\Models\Meal;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Package 2: three meal options per day. Admin-set options win; otherwise a
 * deterministic rotation of standard-plan meals fills the day.
 */
class DailyMenuService
{
    /** @return Collection<int, Meal> exactly up to 3 meals, ordered by position */
    public function optionsFor(CarbonInterface $date): Collection
    {
        $explicit = DailyMenuOption::query()->with('meal.ingredients.stock')
            ->whereDate('date', $date->toDateString())->orderBy('position')->get()
            ->pluck('meal')->filter(fn ($m) => $m && $m->is_active)->values();
        if ($explicit->count() >= 3) {
            return $explicit->take(3);
        }

        $pool = Meal::query()->active()->where('in_standard_plan', true)->with('ingredients.stock')->orderBy('id')->get();
        if ($pool->isEmpty()) {
            return $explicit;
        }
        $start = ($date->dayOfYear * 3) % $pool->count();
        $rotation = collect(range(0, $pool->count() - 1))->map(fn ($i) => $pool[($start + $i) % $pool->count()]);

        return $explicit->concat($rotation->reject(fn ($m) => $explicit->contains('id', $m->id)))->unique('id')->take(3)->values();
    }
}
