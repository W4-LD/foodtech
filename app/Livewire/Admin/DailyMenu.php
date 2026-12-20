<?php

namespace App\Livewire\Admin;

use App\Models\DailyMenuOption;
use App\Models\Meal;
use App\Services\Subscriptions\DailyMenuService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The 3 daily options of the Standard plan. Days without explicit choices rotate automatically. */
#[Layout('components.layouts.staff')]
#[Title('Daily menu')]
class DailyMenu extends Component
{
    public string $from = '';

    public array $grid = [];

    public function mount(): void
    {
        $this->from = today()->toDateString();
        $this->load();
    }

    public function updatedFrom(): void
    {
        $this->load();
    }

    public function load(): void
    {
        $start = Carbon::parse($this->from);
        $explicit = DailyMenuOption::query()->whereBetween('date', [$start->toDateString(), $start->copy()->addDays(13)->toDateString()])->get()
            ->groupBy(fn ($o) => $o->date->toDateString());
        $this->grid = [];
        for ($d = 0; $d < 14; $d++) {
            $date = $start->copy()->addDays($d)->toDateString();
            $rows = $explicit[$date] ?? collect();
            $this->grid[$date] = [
                1 => (string) ($rows->firstWhere('position', 1)?->meal_id ?? ''),
                2 => (string) ($rows->firstWhere('position', 2)?->meal_id ?? ''),
                3 => (string) ($rows->firstWhere('position', 3)?->meal_id ?? ''),
            ];
        }
    }

    public function save(): void
    {
        $this->validate(['grid.*.*' => 'nullable|exists:meals,id']);
        foreach ($this->grid as $date => $positions) {
            $ids = array_filter($positions);
            if (count($ids) !== count(array_unique($ids))) {
                $this->addError("grid.$date", __('The same meal is used twice on :date.', ['date' => Carbon::parse($date)->translatedFormat('j M')]));

                return;
            }
        }
        foreach ($this->grid as $date => $positions) {
            foreach ($positions as $pos => $mealId) {
                if ($mealId) {
                    DailyMenuOption::query()->updateOrCreate(['date' => $date, 'position' => $pos], ['meal_id' => $mealId]);
                } else {
                    DailyMenuOption::query()->whereDate('date', $date)->where('position', $pos)->delete();
                }
            }
        }
        $this->dispatch('toast', message: __('Daily menu saved.'));
    }

    public function render()
    {
        $svc = app(DailyMenuService::class);

        return view('livewire.admin.daily-menu', [
            'meals' => Meal::query()->active()->orderByDesc('in_standard_plan')->orderBy('name')->get(['id', 'name', 'in_standard_plan']),
            'auto' => collect(array_keys($this->grid))->mapWithKeys(fn ($d) => [$d => $svc->optionsFor(Carbon::parse($d))->pluck('name')->join(' · ')]),
        ]);
    }
}
