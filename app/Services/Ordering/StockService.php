<?php

namespace App\Services\Ordering;

use App\Services\Notify;
use App\Exceptions\BusinessRuleException;
use App\Models\Ingredient;
use App\Models\IngredientStock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Ingredient stock. Reservations use a conditional UPDATE
 * (quantity >= needed), so two checkouts racing for the last portion
 * can never both succeed and stock never goes negative.
 */
class StockService
{
    /**
     * Take stock for an order. Must run inside the order's transaction.
     *
     * @param  array<int, float>  $need  ingredient_id => amount (unit of the ingredient)
     * @return list<int> ingredient ids that crossed their low-stock threshold
     */
    public function reserve(array $need, int $orderId): array
    {
        $crossed = [];
        foreach ($need as $ingredientId => $amount) {
            $stock = IngredientStock::query()->where('ingredient_id', $ingredientId)->first();
            $updated = IngredientStock::query()
                ->where('ingredient_id', $ingredientId)
                ->where('quantity', '>=', $amount)
                ->update(['quantity' => DB::raw('quantity - '.((float) $amount)), 'updated_at' => now()]);
            if ($updated === 0) {
                $name = Ingredient::query()->find($ingredientId)?->localized('name') ?? __('An ingredient');
                throw new BusinessRuleException(__('Not enough :name in stock for this order.', ['name' => $name]));
            }
            StockMovement::create([
                'ingredient_id' => $ingredientId, 'change' => -$amount, 'reason' => 'order', 'order_id' => $orderId,
            ]);
            if ($stock && $stock->quantity > $stock->low_stock_threshold && $stock->quantity - $amount <= $stock->low_stock_threshold) {
                $crossed[] = (int) $ingredientId;
            }
        }

        return $crossed;
    }

    /** Put back everything an order took (cancellation). Idempotent per order. */
    public function release(int $orderId): void
    {
        $taken = StockMovement::query()->where('order_id', $orderId)->where('reason', 'order')->get();
        $alreadyReleased = StockMovement::query()->where('order_id', $orderId)->where('reason', 'order_cancelled')->exists();
        if ($alreadyReleased) {
            return;
        }
        foreach ($taken as $m) {
            IngredientStock::query()->where('ingredient_id', $m->ingredient_id)
                ->update(['quantity' => DB::raw('quantity + '.abs($m->change)), 'updated_at' => now()]);
            StockMovement::create([
                'ingredient_id' => $m->ingredient_id, 'change' => abs($m->change), 'reason' => 'order_cancelled', 'order_id' => $orderId,
            ]);
        }
    }

    /** Manual restock / correction from the admin. */
    public function adjust(Ingredient $ingredient, float $change, string $reason, ?User $by = null, ?string $note = null): IngredientStock
    {
        $stock = DB::transaction(function () use ($ingredient, $change, $reason, $by, $note) {
            $stock = IngredientStock::query()->firstOrCreate(['ingredient_id' => $ingredient->id], ['quantity' => 0]);
            $newQty = max(0, $stock->quantity + $change);
            $applied = $newQty - $stock->quantity;
            $stock->update(['quantity' => $newQty]);
            StockMovement::create([
                'ingredient_id' => $ingredient->id, 'change' => $applied, 'reason' => $reason,
                'user_id' => $by?->id, 'note' => $note,
            ]);

            return $stock->fresh();
        });
        if ($by) {   // a person changed the stock: tell the rest of the kitchen and the admins
            $p = ['ingredient_id' => $ingredient->id, 'ingredient' => $ingredient->name, 'reason' => in_array($reason, ['received', 'waste', 'adjustment'], true) ? $reason : 'adjustment',
                'qty' => grams(round((float) $stock->quantity, 1), $ingredient->unit), 'actor' => $by->name];
            Notify::roles([\App\Enums\RoleName::Admin, \App\Enums\RoleName::Chef], 'stock_adjusted', $p, route('kitchen.stock'), 'info', $by->id);
            if ($stock->isLow()) {
                Notify::roles([\App\Enums\RoleName::Admin, \App\Enums\RoleName::Chef], 'low_stock', $p, route('kitchen.stock'), 'warning');
            }
        }

        return $stock;
    }

    public function setQuantity(Ingredient $ingredient, float $quantity, ?User $by = null): IngredientStock
    {
        $current = (float) ($ingredient->stock?->quantity ?? 0);

        return $this->adjust($ingredient, $quantity - $current, 'adjustment', $by, 'Stock count set to '.$quantity);
    }
}
