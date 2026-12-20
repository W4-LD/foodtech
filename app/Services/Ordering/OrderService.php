<?php

namespace App\Services\Ordering;

use App\Enums\OrderStatus;
use App\Events\OrderPlaced;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\Notify;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Checkout. One database transaction: re-validate every plate against the
 * live catalog, reserve stock, snapshot prices and nutrition, create the
 * order. The kitchen sees it immediately after commit.
 */
class OrderService
{
    public function __construct(
        private readonly PlateResolver $resolver,
        private readonly StockService $stock,
    ) {}

    /**
     * @param  list<array{meal_id:?int,name:string,quantity:int,ingredients:array,notes:?string}>  $plates
     * @param  array{customer_name:string,customer_phone:string,customer_email:?string,delivery_address:string,delivery_lat:?float,delivery_lng:?float,delivery_instructions:?string,preferred_delivery_at:?string,notes:?string}  $customer
     * @return array{0: Order, 1: string} the order and the plain tracking token (shown once)
     */
    public function place(array $plates, array $customer, ?User $user = null, array $options = []): array
    {
        if (! Setting::get('accepting_orders', true)) {
            throw new BusinessRuleException(__('The kitchen is not accepting orders right now.'));
        }
        if ($plates === []) {
            throw new BusinessRuleException(__('Your order is empty.'));
        }
        // Delivery zone: Tangier only (also checked on the map and at checkout).
        if (! \App\Support\DeliveryZone::contains($customer['delivery_lat'] ?? null, $customer['delivery_lng'] ?? null)) {
            throw new BusinessRuleException(\App\Support\DeliveryZone::errorMessage());
        }

        $type = $options['type'] ?? 'single';
        $prepaid = (bool) ($options['prepaid'] ?? false);
        $token = Str::random(40);
        $crossed = [];

        $order = DB::transaction(function () use ($plates, $customer, $user, $type, $prepaid, $token, $options, &$crossed) {
            $resolved = [];
            $need = [];
            foreach ($plates as $plate) {
                $qty = max(1, (int) $plate['quantity']);
                $adjust = $options['adjustments'][$plate['meal_id'] ?? 0] ?? app(Cart::class)->adjustmentFor($plate['meal_id'] ?? null);
                $unit = $this->resolver->resolve($plate['ingredients'], $prepaid ? 0 : $adjust);
                foreach ($unit->lines as $line) {
                    $need[$line->ingredientId] = ($need[$line->ingredientId] ?? 0) + $line->amount * $qty;
                }
                $resolved[] = [$plate, $qty, $unit];
            }

            $subtotal = 0;
            $totals = ['calories' => 0, 'protein' => 0, 'carbs' => 0, 'fat' => 0, 'weight' => 0];
            foreach ($resolved as [$plate, $qty, $unit]) {
                $subtotal += $unit->priceCents * $qty;
                $totals['calories'] += $unit->calories * $qty;
                $totals['protein'] += $unit->protein * $qty;
                $totals['carbs'] += $unit->carbs * $qty;
                $totals['fat'] += $unit->fat * $qty;
                $totals['weight'] += $unit->weightG * $qty;
            }
            $fee = $prepaid ? 0 : (int) Setting::get('delivery_fee_cents', 0);
            if ($prepaid) {
                $subtotal = 0;
            }

            $order = Order::create([
                'code' => $this->newCode(),
                'tracking_token_hash' => hash('sha256', $token),
                'user_id' => $user?->id,
                'subscription_id' => $options['subscription_id'] ?? null,
                'type' => $type,
                'status' => OrderStatus::Pending,
                'customer_name' => $customer['customer_name'],
                'customer_phone' => $customer['customer_phone'],
                'customer_email' => $customer['customer_email'] ?? null,
                'delivery_address' => $customer['delivery_address'],
                'delivery_lat' => $customer['delivery_lat'] ?? null,
                'delivery_lng' => $customer['delivery_lng'] ?? null,
                'delivery_instructions' => $customer['delivery_instructions'] ?? null,
                'preferred_delivery_at' => $customer['preferred_delivery_at'] ?? null,
                'time_slot' => $options['time_slot'] ?? null,
                'subtotal_cents' => $subtotal,
                'delivery_fee_cents' => $fee,
                'total_cents' => $subtotal + $fee,
                'currency' => Setting::get('currency', 'MAD'),
                'total_calories' => round($totals['calories'], 1),
                'total_protein' => round($totals['protein'], 1),
                'total_carbs' => round($totals['carbs'], 1),
                'total_fat' => round($totals['fat'], 1),
                'total_weight_g' => round($totals['weight'], 1),
                'notes' => $customer['notes'] ?? null,
            ]);

            foreach ($resolved as [$plate, $qty, $unit]) {
                $item = $order->items()->create([
                    'meal_id' => $plate['meal_id'] ?? null,
                    'name' => Str::limit($plate['name'] ?: 'Custom plate', 100, ''),
                    'quantity' => $qty,
                    'unit_price_cents' => $prepaid ? 0 : $unit->priceCents,
                    'line_total_cents' => $prepaid ? 0 : $unit->priceCents * $qty,
                    'calories' => $unit->calories,
                    'protein' => $unit->protein,
                    'carbs' => $unit->carbs,
                    'fat' => $unit->fat,
                    'weight_g' => $unit->weightG,
                    'notes' => $plate['notes'] ?? null,
                ]);
                foreach ($unit->lines as $line) {
                    $item->ingredients()->create([
                        'ingredient_id' => $line->ingredientId,
                        'name' => $line->name,
                        'unit' => $line->unit,
                        'amount' => $line->amount,
                        'price_cents' => $prepaid ? 0 : $line->priceCents,
                        'calories' => $line->calories,
                        'protein' => $line->protein,
                        'carbs' => $line->carbs,
                        'fat' => $line->fat,
                    ]);
                }
            }

            if (config('foodtech.stock.deduct_on') === 'placed') {
                $crossed = $this->stock->reserve($need, $order->id);
            }

            OrderStatusHistory::create(['order_id' => $order->id, 'to_status' => OrderStatus::Pending, 'user_id' => $user?->id]);

            if (! $prepaid) {
                Payment::create([
                    'order_id' => $order->id,
                    'method' => $options['payment_method'] ?? 'cash_on_delivery',
                    'amount_cents' => $order->total_cents,
                    'currency' => $order->currency,
                    'status' => 'pending',
                ]);
            }

            return $order;
        });

        $order->load('items.ingredients');
        broadcast_safely(new OrderPlaced($order));
        $p = ['code' => $order->code, 'total_cents' => $order->total_cents, 'plates' => $order->plateCount(), 'customer' => $order->customer_name];
        Notify::user($order->user, 'order_placed', $p, route('account.orders.show', $order), 'success');
        if ($order->type !== 'subscription') {   // plan meals are announced in one summary by the daily job
            Notify::admins('order_new', $p, route('admin.orders.show', $order));
            Notify::roles([\App\Enums\RoleName::Chef], 'order_new', $p, route('kitchen.board'));
        }
        foreach ($crossed as $ingredientId) {
            $ing = \App\Models\Ingredient::query()->with('stock')->find($ingredientId);
            if ($ing) {
                Notify::roles([\App\Enums\RoleName::Admin, \App\Enums\RoleName::Chef], 'low_stock',
                    ['ingredient_id' => $ing->id, 'ingredient' => $ing->name, 'qty' => grams(round((float) $ing->stock?->quantity, 1), $ing->unit)], route('kitchen.stock'), 'warning');
            }
        }

        return [$order, $token];
    }

    public function findByTrackingToken(string $token): ?Order
    {
        if (strlen($token) < 20 || strlen($token) > 100) {
            return null;
        }

        return Order::query()->where('tracking_token_hash', hash('sha256', $token))->first();
    }

    private function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = 'FT-';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Order::query()->where('code', $code)->exists());

        return $code;
    }
}
