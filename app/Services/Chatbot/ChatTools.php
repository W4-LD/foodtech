<?php

namespace App\Services\Chatbot;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Ingredient;
use App\Models\Meal;
use App\Models\MealPackage;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\Nutrition\NeedsCalculator;
use App\Services\Ordering\Cart;
use App\Services\Ordering\PlateResolver;

/**
 * Backend tools for the AI assistant. Every meal, ingredient, gram, price,
 * macro, plan and order proposal the assistant mentions comes from here,
 * computed from the real database. Some tools also return a "card" that
 * the chat shows with action buttons (the customer always confirms).
 */
class ChatTools
{
    /** Cards produced during one assistant turn. */
    public array $cards = [];

    public function __construct(
        private readonly MealRecommender $recommender,
        private readonly PlanBuilder $plans,
        private readonly NeedsCalculator $needs,
        private readonly PlateResolver $resolver,
        private readonly Cart $cart,
    ) {}

    private ?User $user = null;

    public function forUser(?User $user): static
    {
        $this->user = $user;
        $this->cards = [];

        return $this;
    }

    /** Tool definitions (JSON Schema), shared by the Anthropic and OpenAI adapters. */
    public function definitions(): array
    {
        $targets = [
            'calories' => ['type' => 'integer', 'description' => 'Target kcal for ONE meal'],
            'min_protein' => ['type' => 'integer', 'description' => 'Minimum grams of protein for one meal'],
            'max_carbs' => ['type' => 'integer', 'description' => 'Maximum grams of carbs for one meal'],
            'max_fat' => ['type' => 'integer', 'description' => 'Maximum grams of fat for one meal'],
            'preferred_proteins' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['chicken', 'beef', 'fish', 'turkey', 'egg', 'tofu']]],
            'exclude_ingredient_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Ingredient ids to avoid (allergies, dislikes) — get ids from list_ingredients'],
            'vegetarian' => ['type' => 'boolean'],
        ];

        return [
            ['name' => 'search_menu', 'description' => 'List meals currently on the FoodTech menu with price, calories, protein, carbs, fat and weight. Use before naming any meal.',
                'parameters' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string', 'description' => 'Optional word to search in meal names (English names)'], 'max_calories' => ['type' => 'integer'], 'min_protein' => ['type' => 'integer'], 'vegetarian' => ['type' => 'boolean']]]],
            ['name' => 'get_meal_details', 'description' => 'Exact recipe of one meal: every ingredient in grams with its calories and macros, totals and price.',
                'parameters' => ['type' => 'object', 'properties' => ['meal_id' => ['type' => 'integer']], 'required' => ['meal_id']]],
            ['name' => 'list_ingredients', 'description' => 'Ingredients available in the kitchen with nutrition and price per 100 g (or per piece), allowed min/max amount and stock status.',
                'parameters' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string'], 'category' => ['type' => 'string', 'enum' => ['Proteins', 'Carbs', 'Vegetables', 'Healthy fats & toppings', 'Sauces']]]]],
            ['name' => 'calculate_plate', 'description' => 'Exact price, calories, protein, carbs, fat and weight of a custom plate. Validates allowed amounts and stock. Use for ANY numbers about a custom or modified plate.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'meal_id' => ['type' => 'integer', 'description' => 'Optional: menu meal this plate is based on (applies its preparation fee)'],
                    'ingredients' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['ingredient_id' => ['type' => 'integer'], 'amount' => ['type' => 'number', 'description' => 'grams, or pieces for piece-based ingredients']], 'required' => ['ingredient_id', 'amount']]],
                ], 'required' => ['ingredients']]],
            ['name' => 'fit_meals_to_targets', 'description' => 'Recommend real menu meals with grams automatically adjusted (within allowed ranges) to match one-meal targets. Shows meal cards with "Add to my order" buttons.',
                'parameters' => ['type' => 'object', 'properties' => ['meal_id' => ['type' => 'integer', 'description' => 'Optional: adjust only this meal'], 'limit' => ['type' => 'integer', 'description' => '1-3, default 3']] + $targets]],
            ['name' => 'calculate_nutrition_needs', 'description' => 'Daily and per-meal calories, protein, carbs and fat from body stats (Mifflin-St Jeor). Use whenever the customer gives weight/height/training.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'weight_kg' => ['type' => 'number'], 'height_cm' => ['type' => 'number'], 'age' => ['type' => 'integer'], 'sex' => ['type' => 'string', 'enum' => ['male', 'female']],
                    'trainings_per_week' => ['type' => 'integer'], 'goal' => ['type' => 'string', 'enum' => ['lose', 'maintain', 'gain']], 'meals_per_day' => ['type' => 'integer', 'description' => 'Meals eaten per day (default 3)'],
                ], 'required' => ['weight_kg', 'height_cm']]],
            ['name' => 'list_packages', 'description' => 'The FoodTech 30-meal packs (Standard, Customize, Athlete): price, price per meal, validity, rules, features.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass]],
            ['name' => 'build_meal_plan', 'description' => 'Build a weekly or monthly meal plan from a FoodTech pack using real meals, with exact grams and macros per meal tuned to per-meal targets. Shows a plan card.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'package_type' => ['type' => 'string', 'enum' => ['standard', 'customize', 'athlete']], 'period' => ['type' => 'string', 'enum' => ['week', 'month']],
                    'meals_per_day' => ['type' => 'integer', 'description' => 'FoodTech meals delivered per day: 1 (lunch) or 2 (lunch + dinner)'],
                ] + $targets, 'required' => ['package_type', 'period']]],
            ['name' => 'propose_order', 'description' => 'Prepare an order proposal (validated, with exact totals and delivery fee) that the customer can confirm with a button. Never claim an order is placed: the customer must press Confirm.',
                'parameters' => ['type' => 'object', 'properties' => ['items' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'meal_id' => ['type' => 'integer'], 'quantity' => ['type' => 'integer'], 'name' => ['type' => 'string'],
                    'ingredients' => ['type' => 'array', 'description' => 'Optional custom grams; omit to use the meal recipe', 'items' => ['type' => 'object', 'properties' => ['ingredient_id' => ['type' => 'integer'], 'amount' => ['type' => 'number']], 'required' => ['ingredient_id', 'amount']]],
                ]]]], 'required' => ['items']]],
            ['name' => 'get_my_orders', 'description' => 'The signed-in customer’s recent orders with status (to answer “where is my order?”).',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass]],
            ['name' => 'get_my_profile', 'description' => 'The signed-in customer’s nutrition goals, excluded ingredients, saved address (Tangier) and active subscription.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass]],
        ];
    }

    /** Runs a tool and returns JSON-serialisable data for the model. */
    public function run(string $name, array $in): array
    {
        try {
            return match ($name) {
                'search_menu' => $this->searchMenu($in),
                'get_meal_details' => $this->mealDetails((int) ($in['meal_id'] ?? 0)),
                'list_ingredients' => $this->ingredients($in),
                'calculate_plate' => $this->calculatePlate($in),
                'fit_meals_to_targets' => $this->fitMeals($in),
                'calculate_nutrition_needs' => $this->nutritionNeeds($in),
                'list_packages' => $this->packages(),
                'build_meal_plan' => $this->mealPlan($in),
                'propose_order' => $this->proposeOrder($in),
                'get_my_orders' => $this->myOrders(),
                'get_my_profile' => $this->myProfile(),
                default => ['error' => "Unknown tool $name"],
            };
        } catch (BusinessRuleException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    // ---------------------------------------------------------------- tools

    private function searchMenu(array $in): array
    {
        $q = trim((string) ($in['query'] ?? ''));
        $meals = Meal::query()->active()->with(['ingredients.stock', 'category'])
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('description', 'like', "%$q%")))->orderBy('sort_order')->get();
        $out = [];
        foreach ($meals as $m) {
            $t = $m->totals();
            if (isset($in['max_calories']) && $t->calories > $in['max_calories']) {
                continue;
            }
            if (isset($in['min_protein']) && $t->protein < $in['min_protein']) {
                continue;
            }
            if (! empty($in['vegetarian']) && $m->ingredients->contains(fn ($i) => preg_match('/chicken|beef|kofta|salmon|tuna|turkey|shrimp/i', $i->name))) {
                continue;
            }
            $out[] = ['meal_id' => $m->id, 'name' => $m->localized('name'), 'category' => $m->category?->localized('name'), 'price' => money($t->priceCents), 'price_cents' => $t->priceCents,
                'calories' => round($t->calories), 'protein_g' => round($t->protein, 1), 'carbs_g' => round($t->carbs, 1), 'fat_g' => round($t->fat, 1), 'weight_g' => round($t->weightG), 'available' => $m->isAvailable()];
        }

        return ['meals' => $out, 'count' => count($out)];
    }

    private function mealDetails(int $id): array
    {
        $m = Meal::query()->active()->with(['ingredients.stock'])->find($id);
        if (! $m) {
            return ['error' => 'Meal not found on the current menu.'];
        }
        $t = $m->totals();

        return ['meal_id' => $m->id, 'name' => $m->localized('name'), 'description' => $m->localized('description'), 'preparation_fee' => money($m->price_adjustment_cents),
            'ingredients' => $this->lines($t), 'totals' => $this->totals($t), 'available' => $m->isAvailable()];
    }

    private function ingredients(array $in): array
    {
        $q = trim((string) ($in['query'] ?? ''));
        $items = Ingredient::query()->active()->with(['stock', 'category'])
            ->when($q !== '', fn ($x) => $x->where('name', 'like', "%$q%"))
            ->when(! empty($in['category']), fn ($x) => $x->whereHas('category', fn ($c) => $c->where('name', $in['category'])))
            ->orderBy('ingredient_category_id')->orderBy('sort_order')->get();

        return ['ingredients' => $items->map(fn (Ingredient $i) => [
            'ingredient_id' => $i->id, 'name' => $i->localized('name'), 'category' => $i->category?->name, 'unit' => $i->unit, 'per' => $i->unit === 'piece' ? '1 piece' : '100 g',
            'price' => money($i->price_cents), 'calories' => (float) $i->calories, 'protein_g' => (float) $i->protein, 'carbs_g' => (float) $i->carbs, 'fat_g' => (float) $i->fat,
            'min' => (float) $i->min_amount, 'max' => (float) $i->max_amount, 'step' => (float) $i->step, 'in_stock' => $i->isAvailable((float) $i->default_amount),
        ])->values()->all()];
    }

    private function calculatePlate(array $in): array
    {
        $recipe = $this->recipeFrom($in['ingredients'] ?? []);
        $meal = isset($in['meal_id']) ? Meal::query()->find($in['meal_id']) : null;
        $t = $this->resolver->resolve($recipe, $this->cart->adjustmentFor($meal?->id));

        return ['ingredients' => $this->lines($t), 'totals' => $this->totals($t)];
    }

    private function fitMeals(array $in): array
    {
        $c = $this->criteria($in);
        if (! empty($in['meal_id'])) {
            $meal = Meal::query()->active()->find($in['meal_id']);
            $recs = $meal && ($r = $this->recommender->fit($meal, $c)) ? [$r] : [];
        } else {
            $recs = $this->recommender->recommend($c, max(1, min(3, (int) ($in['limit'] ?? 3))));
        }
        if ($recs === []) {
            return ['error' => 'No meal on the menu matches (excluded ingredients or out of stock).'];
        }
        $this->cards[] = ['type' => 'meals', 'items' => $recs];

        return ['meals' => array_map(fn ($r) => ['meal_id' => $r['meal_id'], 'name' => $r['name'], 'grams' => array_map(fn ($l) => ['ingredient_id' => $l['ingredient_id'], 'name' => $l['name'], 'amount' => $l['amount'], 'unit' => $l['unit']], $r['ingredients']),
            'totals' => ['price' => money($r['totals']['price_cents']), 'calories' => round($r['totals']['calories']), 'protein_g' => round($r['totals']['protein'], 1), 'carbs_g' => round($r['totals']['carbs'], 1), 'fat_g' => round($r['totals']['fat'], 1)],
            'targets_met' => $r['all_met'], 'portions_adjusted' => $r['tuned']], $recs), 'shown_to_customer_as_cards' => true];
    }

    private function nutritionNeeds(array $in): array
    {
        $r = $this->needs->calculate($in);
        $this->cards[] = ['type' => 'needs', 'data' => $r];

        return $r + ['shown_to_customer_as_card' => true];
    }

    private function packages(): array
    {
        return ['packages' => MealPackage::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn (MealPackage $p) => [
            'package_type' => $p->type->value, 'name' => $p->localized('name'), 'price' => money($p->price_cents), 'meals' => $p->meals_count,
            'price_per_meal' => money($p->pricePerMealCents()), 'valid_days' => $p->duration_days, 'customization' => $p->localized('customization'),
            'features' => $p->localized('features'), 'delivery' => $p->localized('delivery_conditions'), 'subscribe_url' => route('plans.subscribe', $p),
        ])->all(), 'note' => 'A customer account is required to subscribe. Delivery in Tangier only.'];
    }

    private function mealPlan(array $in): array
    {
        $plan = $this->plans->build([
            'package_type' => $in['package_type'] ?? 'customize', 'period' => $in['period'] ?? 'week', 'meals_per_day' => $in['meals_per_day'] ?? 2,
            'calories' => $in['calories'] ?? null, 'protein' => $in['min_protein'] ?? null, 'carbs' => $in['max_carbs'] ?? null, 'fat' => $in['max_fat'] ?? null,
            'vegetarian' => $in['vegetarian'] ?? false, 'exclude_ingredient_ids' => $in['exclude_ingredient_ids'] ?? [], 'preferred_proteins' => $in['preferred_proteins'] ?? [],
        ]);
        $this->cards[] = ['type' => 'plan', 'data' => $plan];

        // Compact version for the model (the customer sees the full card).
        return ['package' => $plan['package'], 'period' => $plan['period'], 'meals' => $plan['meals'], 'distinct_meals' => $plan['distinct_meals'],
            'average_per_meal' => $plan['average_per_meal'], 'targets_per_meal' => $plan['targets_per_meal'],
            'first_days' => array_map(fn ($d) => ['day' => $d['day'], 'meals' => array_map(fn ($m) => $m['name'].' ('.round($m['totals']['calories']).' kcal, '.round($m['totals']['protein']).' g protein)', $d['meals'])], array_slice($plan['days'], 0, 3)),
            'shown_to_customer_as_card' => true];
    }

    private function proposeOrder(array $in): array
    {
        $items = [];
        $subtotal = 0;
        foreach (array_slice($in['items'] ?? [], 0, Cart::MAX_ITEMS) as $it) {
            $meal = ! empty($it['meal_id']) ? Meal::query()->active()->with('ingredients')->find($it['meal_id']) : null;
            if (! empty($it['meal_id']) && ! $meal) {
                return ['error' => "Meal {$it['meal_id']} is not on the menu."];
            }
            $recipe = ! empty($it['ingredients']) ? $this->recipeFrom($it['ingredients']) : ($meal ? $meal->recipe() : []);
            if (! $recipe) {
                return ['error' => 'Each item needs a meal_id or ingredients.'];
            }
            $qty = max(1, min(Cart::MAX_QUANTITY, (int) ($it['quantity'] ?? 1)));
            $t = $this->resolver->resolve($recipe, $this->cart->adjustmentFor($meal?->id));
            $name = $meal ? $meal->localized('name') : mb_substr((string) ($it['name'] ?? __('Custom plate')), 0, 100);
            $items[] = ['meal_id' => $meal?->id, 'name' => $name, 'quantity' => $qty, 'ingredients' => $this->lines($t), 'unit' => $this->totals($t), 'line_cents' => $t->priceCents * $qty];
            $subtotal += $t->priceCents * $qty;
        }
        if (! $items) {
            return ['error' => 'The order is empty.'];
        }
        $fee = (int) Setting::get('delivery_fee_cents', 0);
        $proposal = ['items' => $items, 'subtotal_cents' => $subtotal, 'delivery_fee_cents' => $fee, 'total_cents' => $subtotal + $fee];
        $this->cards[] = ['type' => 'proposal', 'data' => $proposal];

        return ['items' => array_map(fn ($i) => ['name' => $i['name'], 'quantity' => $i['quantity'], 'price_each' => $i['unit']['price'], 'calories_each' => $i['unit']['calories']], $items),
            'subtotal' => money($subtotal), 'delivery_fee' => money($fee), 'total' => money($subtotal + $fee),
            'status' => 'proposal_shown — NOT placed. The customer must press “Confirm & place order” (cash on delivery, Tangier only) or “Add to cart”.'];
    }

    private function myOrders(): array
    {
        if (! $this->user) {
            return ['error' => 'The customer is not signed in. Guests can track an order with the private link or the order code + phone at '.route('track.lookup').'.'];
        }

        return ['orders' => $this->user->orders()->latest()->take(5)->get()->map(fn (Order $o) => [
            'code' => $o->code, 'status' => __($o->status->label()), 'placed' => $o->created_at->toDateTimeString(), 'total' => money($o->total_cents),
            'tracking_url' => route('account.orders.show', $o), 'active' => $o->status->isActive(),
        ])->all()];
    }

    private function myProfile(): array
    {
        if (! $this->user) {
            return ['error' => 'The customer is not signed in.'];
        }
        $c = $this->user->customer;
        $sub = $this->user->subscriptions()->with('package')->where('status', 'active')->latest()->first();

        return [
            'name' => $this->user->name,
            'daily_goals' => ['calories' => $c?->calorie_goal, 'protein_g' => $c?->protein_goal, 'carbs_g' => $c?->carbs_goal, 'fat_g' => $c?->fat_goal],
            'preferred_proteins' => $c?->preferred_proteins ?? [],
            'excluded_ingredients' => Ingredient::query()->whereIn('id', $c?->excluded_ingredient_ids ?? [])->get(['id', 'name'])->map(fn ($i) => ['ingredient_id' => $i->id, 'name' => $i->localized('name')])->all(),
            'has_saved_tangier_address' => $c && \App\Support\DeliveryZone::contains($c->default_lat, $c->default_lng),
            'active_subscription' => $sub ? ['package' => $sub->package->localized('name'), 'package_type' => $sub->package->type->value, 'remaining_meals' => $sub->remainingMeals()] : null,
        ];
    }

    // ---------------------------------------------------------------- helpers

    private function criteria(array $in): Criteria
    {
        $excluded = array_map('intval', $in['exclude_ingredient_ids'] ?? []);
        if ($this->user?->customer) {
            $excluded = array_values(array_unique([...$excluded, ...($this->user->customer->excluded_ingredient_ids ?? [])]));
        }

        return new Criteria(
            targetCalories: isset($in['calories']) ? (int) $in['calories'] : null,
            minProtein: isset($in['min_protein']) ? (int) $in['min_protein'] : null,
            maxCarbs: isset($in['max_carbs']) ? (int) $in['max_carbs'] : null,
            maxFat: isset($in['max_fat']) ? (int) $in['max_fat'] : null,
            preferredProteins: array_values(array_intersect(['chicken', 'beef', 'fish', 'turkey', 'egg', 'tofu'], $in['preferred_proteins'] ?? [])),
            excludedIngredientIds: $excluded,
            vegetarian: (bool) ($in['vegetarian'] ?? false),
        );
    }

    private function recipeFrom(array $rows): array
    {
        return array_values(array_filter(array_map(fn ($r) => ['ingredient_id' => (int) ($r['ingredient_id'] ?? 0), 'amount' => (float) ($r['amount'] ?? 0)], $rows), fn ($r) => $r['ingredient_id'] > 0 && $r['amount'] > 0));
    }

    private function lines(\App\Services\Nutrition\PlateTotals $t): array
    {
        $names = Ingredient::query()->whereIn('id', array_map(fn ($l) => $l->ingredientId, $t->lines))->get()->keyBy('id');

        return array_map(fn ($l) => ['ingredient_id' => $l->ingredientId, 'name' => $names[$l->ingredientId]?->localized('name') ?? $l->name, 'amount' => $l->amount, 'unit' => $l->unit,
            'calories' => round($l->calories, 1), 'protein_g' => round($l->protein, 1), 'carbs_g' => round($l->carbs, 1), 'fat_g' => round($l->fat, 1), 'price' => money($l->priceCents)], $t->lines);
    }

    private function totals(\App\Services\Nutrition\PlateTotals $t): array
    {
        return ['price' => money($t->priceCents), 'price_cents' => $t->priceCents, 'calories' => round($t->calories), 'protein_g' => round($t->protein, 1),
            'carbs_g' => round($t->carbs, 1), 'fat_g' => round($t->fat, 1), 'weight_g' => round($t->weightG)];
    }
}
