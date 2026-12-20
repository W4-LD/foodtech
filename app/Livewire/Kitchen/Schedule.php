<?php

namespace App\Livewire\Kitchen;

use App\Models\Ingredient;
use App\Models\SubscriptionMeal;
use App\Services\Subscriptions\SubscriptionService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Subscription prep')]
class Schedule extends Component
{
    #[Url]
    public string $date = '';

    public function mount(): void
    {
        $this->date = $this->date ?: today()->toDateString();
    }

    public function shift(int $days): void
    {
        $this->date = Carbon::parse($this->date)->addDays($days)->toDateString();
    }

    public function generate(SubscriptionService $subs): void
    {
        $d = Carbon::parse($this->date);
        if ($d->lt(today()) || $d->gt(today()->addDay())) {
            $this->dispatch('toast', type: 'error', message: __('Orders can be generated for today or tomorrow.'));

            return;
        }
        $r = $subs->generateOrders($d);
        $this->dispatch('toast', type: $r['failed'] ? 'error' : 'success', message: __(':n order(s) sent to the board.', ['n' => $r['created']]).($r['failed'] ? ' '.__(':n failed:', ['n' => count($r['failed'])]).' '.implode(' ', $r['failed']) : ''));
    }

    public function render()
    {
        $meals = SubscriptionMeal::query()->with(['subscription.user', 'subscription.package', 'ingredientLines.ingredient'])
            ->whereDate('delivery_date', $this->date)->where('status', '!=', 'skipped')
            ->whereHas('subscription', fn ($q) => $q->whereIn('status', ['active', 'completed']))
            ->orderByRaw("case time_slot when 'lunch' then 0 else 1 end")->get();

        // Prep list: total quantity of each ingredient for the day vs. stock.
        $prep = [];
        foreach ($meals as $m) {
            foreach ($m->ingredientLines as $l) {
                $prep[$l->ingredient_id] = ($prep[$l->ingredient_id] ?? 0) + (float) $l->amount;
            }
        }
        $ings = Ingredient::query()->with('stock')->whereIn('id', array_keys($prep))->get()->keyBy('id');
        $prepList = collect($prep)->map(fn ($qty, $id) => ['ingredient' => $ings[$id], 'qty' => $qty, 'stock' => $ings[$id]->availableQuantity()])->sortBy(fn ($r) => $r['ingredient']->name)->values();

        return view('livewire.kitchen.schedule', [
            'slots' => $meals->groupBy('time_slot'),
            'prepList' => $prepList,
            'unchosen' => $meals->filter(fn ($m) => ! $m->isChosen())->count(),
            'pending' => $meals->where('status', 'scheduled')->count(),
        ]);
    }
}
