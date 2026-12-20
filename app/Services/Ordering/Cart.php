<?php

namespace App\Services\Ordering;

use App\Models\Meal;
use App\Models\Setting;
use App\Services\Nutrition\PlateTotals;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Session cart, so guests can order without an account.
 * Each item is one plate configuration × quantity (identical plates).
 * Prices are never stored: they are recalculated from the catalog on read.
 */
class Cart
{
    private const KEY = 'cart.items';

    public const MAX_ITEMS = 20;

    public const MAX_QUANTITY = 30;

    public function __construct(private readonly PlateResolver $resolver) {}

    /** @return list<array{id:string,meal_id:?int,name:string,quantity:int,ingredients:array,notes:?string}> */
    public function items(): array
    {
        return Session::get(self::KEY, []);
    }

    public function count(): int
    {
        return (int) array_sum(array_column($this->items(), 'quantity'));
    }

    public function isEmpty(): bool
    {
        return $this->items() === [];
    }

    /** Adds a plate; validates the recipe first. Returns the item id. */
    public function add(array $recipe, int $quantity = 1, ?int $mealId = null, ?string $name = null, ?string $notes = null): string
    {
        $items = $this->items();
        if (count($items) >= self::MAX_ITEMS) {
            throw new \App\Exceptions\BusinessRuleException(__('Your order can contain up to :n different plates.', ['n' => self::MAX_ITEMS]));
        }
        $recipe = $this->resolver->normalize($recipe);
        $this->resolver->resolve($recipe, $this->adjustmentFor($mealId));
        $id = (string) Str::uuid();
        $items[] = [
            'id' => $id,
            'meal_id' => $mealId,
            'name' => $name ?: ($mealId ? (Meal::find($mealId)?->name ?? 'Custom plate') : 'Custom plate'),
            'quantity' => max(1, min(self::MAX_QUANTITY, $quantity)),
            'ingredients' => $recipe,
            'notes' => $notes ? Str::limit($notes, 300, '') : null,
        ];
        Session::put(self::KEY, $items);

        return $id;
    }

    public function update(string $id, array $changes): void
    {
        $items = array_map(function ($item) use ($id, $changes) {
            if ($item['id'] !== $id) {
                return $item;
            }
            if (isset($changes['quantity'])) {
                $item['quantity'] = max(1, min(self::MAX_QUANTITY, (int) $changes['quantity']));
            }
            if (array_key_exists('ingredients', $changes)) {
                $recipe = $this->resolver->normalize($changes['ingredients']);
                $this->resolver->resolve($recipe, $this->adjustmentFor($item['meal_id']));
                $item['ingredients'] = $recipe;
            }
            if (array_key_exists('notes', $changes)) {
                $item['notes'] = $changes['notes'] ? Str::limit($changes['notes'], 300, '') : null;
            }
            if (isset($changes['name'])) {
                $item['name'] = Str::limit($changes['name'], 100, '');
            }

            return $item;
        }, $this->items());
        Session::put(self::KEY, $items);
    }

    public function remove(string $id): void
    {
        Session::put(self::KEY, array_values(array_filter($this->items(), fn ($i) => $i['id'] !== $id)));
    }

    public function clear(): void
    {
        Session::forget(self::KEY);
    }

    /** Fixed fee added to custom plates; menu meals carry their own adjustment. */
    public function adjustmentFor(?int $mealId): int
    {
        if ($mealId) {
            return (int) (Meal::query()->whereKey($mealId)->value('price_adjustment_cents') ?? 0);
        }

        return (int) Setting::get('custom_plate_fee_cents', 0);
    }

    /**
     * Live summary for display.
     *
     * @return array{items: list<array>, totals: PlateTotals, delivery_fee_cents:int, total_cents:int, problems: list<string>}
     */
    public function summary(): array
    {
        $rows = [];
        $plates = [];
        $problems = [];
        foreach ($this->items() as $item) {
            try {
                $unit = $this->resolver->resolve($item['ingredients'], $this->adjustmentFor($item['meal_id']));
                $error = null;
            } catch (\App\Exceptions\BusinessRuleException $e) {
                $unit = $this->resolver->resolve($item['ingredients'], $this->adjustmentFor($item['meal_id']), strict: false);
                $error = $e->getMessage();
                $problems[] = "{$item['name']}: {$error}";
            }
            $line = $unit->times($item['quantity']);
            $plates[] = $line;
            $rows[] = $item + ['unit' => $unit, 'line' => $line, 'error' => $error];
        }
        $totals = PlateTotals::sum($plates);
        $fee = $rows ? (int) Setting::get('delivery_fee_cents', 0) : 0;

        return [
            'items' => $rows,
            'totals' => $totals,
            'delivery_fee_cents' => $fee,
            'total_cents' => $totals->priceCents + $fee,
            'problems' => $problems,
        ];
    }
}
