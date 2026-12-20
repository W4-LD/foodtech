<?php

namespace App\Livewire\Concerns;

use App\Exceptions\BusinessRuleException;
use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Services\Ordering\PlateResolver;
use Livewire\Attributes\Computed;

/**
 * Gram-level plate editing with live price and nutrition.
 * `$lines` = [['ingredient_id' => int, 'amount' => float], …]
 */
trait EditsPlate
{
    public array $lines = [];

    public string $ingredientSearch = '';

    public ?int $pickerCategory = null;

    public bool $pickerOpen = false;

    /** Ingredient ids the editor may not use (e.g. customer exclusions). */
    protected function blockedIngredientIds(): array
    {
        return [];
    }

    protected function plateAdjustmentCents(): int
    {
        return 0;
    }

    public function addIngredient(int $id): void
    {
        $ing = Ingredient::query()->active()->find($id);
        if (! $ing) {
            return;
        }
        foreach ($this->lines as $l) {
            if ((int) $l['ingredient_id'] === $id) {
                $this->dispatch('toast', message: __(':name is already on the plate.', ['name' => $ing->localized('name')]));

                return;
            }
        }
        if (count($this->lines) >= PlateResolver::MAX_INGREDIENTS) {
            $this->dispatch('toast', type: 'error', message: __('A plate can hold up to :n ingredients.', ['n' => PlateResolver::MAX_INGREDIENTS]));

            return;
        }
        $this->lines[] = ['ingredient_id' => $ing->id, 'amount' => (float) $ing->default_amount];
        $this->pickerOpen = false;
        $this->ingredientSearch = '';
        unset($this->plate, $this->lineIngredients);
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        unset($this->plate, $this->lineIngredients);
    }

    public function bump(int $index, int $direction): void
    {
        $ing = $this->lineIngredients[$this->lines[$index]['ingredient_id'] ?? 0] ?? null;
        if (! $ing) {
            return;
        }
        $new = (float) $this->lines[$index]['amount'] + $direction * (float) $ing->step;
        $this->lines[$index]['amount'] = round(max($ing->min_amount, min($ing->max_amount, $new)), 2);
        unset($this->plate);
    }

    public function updatedLines(): void
    {
        foreach ($this->lines as $i => $l) {
            $this->lines[$i]['amount'] = is_numeric($l['amount']) ? round((float) $l['amount'], 2) : 0;
        }
        unset($this->plate);
    }

    /** @return array{totals: \App\Services\Nutrition\PlateTotals, error: ?string} */
    #[Computed]
    public function plate(): array
    {
        $resolver = app(PlateResolver::class);
        $recipe = $this->recipe();
        if (! $recipe) {
            return ['totals' => \App\Services\Nutrition\PlateTotals::empty(), 'error' => __('Add at least one ingredient.')];
        }
        try {
            return ['totals' => $resolver->resolve($recipe, $this->plateAdjustmentCents()), 'error' => null];
        } catch (BusinessRuleException $e) {
            return ['totals' => $resolver->resolve($recipe, $this->plateAdjustmentCents(), strict: false), 'error' => $e->getMessage()];
        }
    }

    #[Computed]
    public function lineIngredients()
    {
        return Ingredient::query()->with('stock')->whereIn('id', array_column($this->lines, 'ingredient_id'))->get()->keyBy('id');
    }

    #[Computed]
    public function pickerGroups()
    {
        $used = array_map('intval', array_column($this->lines, 'ingredient_id'));
        $blocked = $this->blockedIngredientIds();

        return IngredientCategory::query()->orderBy('sort_order')->with(['ingredients' => fn ($q) => $q->active()->with('stock')->orderBy('sort_order')
            ->when($this->ingredientSearch !== '', fn ($q) => $q->where('name', 'like', '%'.$this->ingredientSearch.'%'))])
            ->when($this->pickerCategory, fn ($q) => $q->whereKey($this->pickerCategory))
            ->get()
            ->map(function ($c) use ($used, $blocked) {
                $c->setRelation('ingredients', $c->ingredients->reject(fn ($i) => in_array($i->id, $used, true) || in_array($i->id, $blocked, true))->values());

                return $c;
            })
            ->filter(fn ($c) => $c->ingredients->isNotEmpty());
    }

    #[Computed]
    public function pickerCategories()
    {
        return IngredientCategory::query()->orderBy('sort_order')->get(['id', 'name']);
    }

    protected function recipe(): array
    {
        return app(PlateResolver::class)->normalize(array_values(array_filter($this->lines, fn ($l) => (float) ($l['amount'] ?? 0) > 0)));
    }

    protected function loadRecipe(array $recipe): void
    {
        $this->lines = array_map(fn ($l) => ['ingredient_id' => (int) $l['ingredient_id'], 'amount' => (float) $l['amount']], array_values($recipe));
        unset($this->plate, $this->lineIngredients);
    }
}
