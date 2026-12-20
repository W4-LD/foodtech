<?php

namespace App\Livewire\Kitchen;

use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\Ordering\StockService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Inventory workflow: receive deliveries, record waste, correct counts. */
#[Layout('components.layouts.staff')]
#[Title('Stock')]
class Stock extends Component
{
    public string $search = '';

    public bool $lowOnly = false;

    public ?int $adjusting = null;

    public string $mode = 'received';   // received | waste | count

    public ?float $quantity = null;

    public string $note = '';

    public bool $showAdjust = false;

    public function open(int $id, string $mode = 'received'): void
    {
        $this->adjusting = $id;
        $this->mode = $mode;
        $this->quantity = null;
        $this->note = '';
        $this->showAdjust = true;
    }

    public function apply(StockService $stock): void
    {
        $this->validate(['mode' => 'in:received,waste,count', 'quantity' => 'required|numeric|min:0|max:10000000', 'note' => 'nullable|string|max:200']);
        $ing = Ingredient::query()->with('stock')->findOrFail($this->adjusting);
        match ($this->mode) {
            'received' => $stock->adjust($ing, (float) $this->quantity, 'received', auth()->user(), $this->note ?: null),
            'waste' => $stock->adjust($ing, -(float) $this->quantity, 'waste', auth()->user(), $this->note ?: null),
            'count' => $stock->setQuantity($ing, (float) $this->quantity, auth()->user()),
        };
        $this->showAdjust = false;
        $this->dispatch('toast', message: __('Stock updated for :name.', ['name' => $ing->localized('name')]));
    }

    public function setThreshold(int $id, $value): void
    {
        abort_unless(is_numeric($value) && $value >= 0, 422);
        Ingredient::query()->findOrFail($id)->stock()->updateOrCreate([], ['low_stock_threshold' => (float) $value]);
    }

    public function render()
    {
        $ingredients = Ingredient::query()->with(['stock', 'category'])
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')->get()
            ->when($this->lowOnly, fn ($c) => $c->filter(fn ($i) => $i->stock?->isLow()));

        return view('livewire.kitchen.stock', [
            'ingredients' => $ingredients,
            'movements' => StockMovement::query()->with(['ingredient', 'user'])->latest('id')->take(15)->get(),
            'current' => $this->adjusting ? Ingredient::query()->with('stock')->find($this->adjusting) : null,
        ]);
    }
}
