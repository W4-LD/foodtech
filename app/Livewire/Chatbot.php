<?php

namespace App\Livewire;

use App\Enums\PackageType;
use App\Exceptions\BusinessRuleException;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\SavedMeal;
use App\Models\SubscriptionMeal;
use App\Services\Chatbot\AiAgent;
use App\Services\Chatbot\ChatbotService;
use App\Services\Ordering\Cart;
use App\Services\Ordering\OrderService;
use App\Services\Subscriptions\SubscriptionService;
use App\Support\DeliveryZone;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Nutrition & ordering assistant. Suggestions, plans and order proposals are
 * built from the real menu. "Add to My Order" fills the cart; "Confirm &
 * place order" is the only way an order is created, and only after the
 * customer presses it.
 */
#[Title('Nutrition assistant')]
class Chatbot extends Component
{
    public string $message = '';

    public int $conversationId;

    public function mount(ChatbotService $bot): void
    {
        $conv = $bot->conversation(auth()->id(), session()->getId());
        $bot->greet($conv);
        $this->conversationId = $conv->id;
    }

    public function send(?string $text = null): void
    {
        $text = trim($text ?? $this->message);
        if ($text === '') {
            return;
        }
        $this->message = '';
        app(ChatbotService::class)->handle($this->conversation(), $text, auth()->user());
        $this->dispatch('chat-scrolled');
    }

    public function restart(): void
    {
        $conv = $this->conversation();
        $conv->messages()->delete();
        $conv->update(['criteria' => null]);
        app(ChatbotService::class)->greet($conv);
    }

    // ---------------------------------------------------------------- meal cards

    public function addToOrder(int $messageId, int $card, int $index, Cart $cart): void
    {
        $rec = $this->mealItem($messageId, $card, $index);
        try {
            $cart->add($this->recipeOf($rec['ingredients']), 1, $rec['meal_id'] ?? null, $rec['name']);
            $this->dispatch('cart-updated');
            $this->dispatch('toast', message: __(':name added. Review your order whenever you’re ready — nothing is sent until you confirm.', ['name' => $rec['name']]));
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function edit(int $messageId, int $card, int $index)
    {
        $rec = $this->mealItem($messageId, $card, $index);
        session()->put('builder.prefill', ['meal_id' => $rec['meal_id'] ?? null, 'name' => $rec['name'], 'ingredients' => $this->recipeOf($rec['ingredients'])]);

        return $this->redirectRoute('order.build');
    }

    public function save(int $messageId, int $card, int $index): void
    {
        abort_unless(auth()->user()?->hasRole('customer'), 403);
        $rec = $this->mealItem($messageId, $card, $index);
        SavedMeal::query()->create(['user_id' => auth()->id(), 'meal_id' => $rec['meal_id'] ?? null, 'name' => $rec['name'], 'ingredients' => $this->recipeOf($rec['ingredients'])]);
        $this->dispatch('toast', message: __('Saved to your meals.'));
    }

    // ---------------------------------------------------------------- order proposals

    public function addProposal(int $messageId, int $card, Cart $cart): void
    {
        $p = $this->card($messageId, $card, 'proposal')['data'];
        try {
            foreach ($p['items'] as $it) {
                $cart->add($this->recipeOf($it['ingredients']), (int) $it['quantity'], $it['meal_id'] ?? null, $it['name']);
            }
            $this->dispatch('cart-updated');
            $this->dispatch('toast', message: __('Added to your order. Review it and confirm at checkout.'));
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    /** Places the proposed order — only when the signed-in customer presses Confirm. */
    public function placeProposal(int $messageId, int $card, OrderService $orders)
    {
        $user = auth()->user();
        if (! $user?->hasRole('customer')) {
            $this->addProposal($messageId, $card, app(Cart::class));

            return $this->redirectRoute('checkout');
        }
        $c = $user->customer;
        if (! $c || ! DeliveryZone::contains($c->default_lat, $c->default_lng) || ! $c->default_address || ! $user->phone) {
            $this->addProposal($messageId, $card, app(Cart::class));
            session()->flash('error', __('Add your Tangier delivery address to finish the order.'));

            return $this->redirectRoute('checkout');
        }
        $msg = $this->messageModel($messageId);
        $payload = $msg->payload;
        if (! empty($payload['cards'][$card]['placed_order'])) {
            return $this->redirectRoute('account.orders.show', $payload['cards'][$card]['placed_order']);
        }
        $p = $this->card($messageId, $card, 'proposal')['data'];
        try {
            [$order] = $orders->place(
                array_map(fn ($it) => ['meal_id' => $it['meal_id'] ?? null, 'name' => $it['name'], 'quantity' => (int) $it['quantity'], 'ingredients' => $this->recipeOf($it['ingredients']), 'notes' => null], $p['items']),
                ['customer_name' => $user->name, 'customer_phone' => $user->phone, 'customer_email' => $user->email, 'delivery_address' => $c->default_address,
                    'delivery_lat' => $c->default_lat, 'delivery_lng' => $c->default_lng, 'delivery_instructions' => $c->delivery_instructions, 'notes' => __('Ordered with the nutrition assistant')],
                $user,
            );
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return null;
        }
        $payload['cards'][$card]['placed_order'] = $order->id;
        $msg->update(['payload' => $payload]);
        $this->conversation()->messages()->create(['role' => 'assistant', 'content' => __('Order :code placed! Pay :total in cash when it arrives. You can follow it live.', ['code' => $order->code, 'total' => money($order->total_cents)]),
            'payload' => ['cards' => [['type' => 'order_placed', 'data' => ['order_id' => $order->id, 'code' => $order->code]]]]]);
        $this->dispatch('cart-updated');
        $this->dispatch('chat-scrolled');

        return null;
    }

    // ---------------------------------------------------------------- plans and needs

    /** Fills the customer's empty upcoming plan meals (Customize / Athlete) with the plan's meals. */
    public function fillPlan(int $messageId, int $card, SubscriptionService $subs): void
    {
        $user = auth()->user();
        abort_unless($user?->hasRole('customer'), 403);
        $plan = $this->card($messageId, $card, 'plan')['data'];
        $sub = $user->subscriptions()->with('package')->where('status', 'active')->latest()->first();
        if (! $sub || $sub->package->type === PackageType::Standard) {
            $this->dispatch('toast', type: 'error', message: __('You need an active Customize or Athlete plan to fill it with these meals.'));

            return;
        }
        $meals = collect($plan['days'])->flatMap(fn ($d) => $d['meals'])->values();
        $slots = SubscriptionMeal::query()->where('subscription_id', $sub->id)->where('status', 'scheduled')->whereNull('name')
            ->whereDate('delivery_date', '>', today()->toDateString())->orderBy('delivery_date')->orderByRaw("case time_slot when 'lunch' then 0 else 1 end")->get();
        $filled = 0;
        foreach ($slots as $i => $slot) {
            $m = $meals[$i % max(1, $meals->count())] ?? null;
            if (! $m) {
                break;
            }
            try {
                $subs->setSlot($slot, $user, $this->recipeOf($m['ingredients']), $m['meal_id'], $m['name']);
                $filled++;
            } catch (BusinessRuleException) {
            }
        }
        $this->dispatch('toast', message: $filled ? __(':n plan meals filled.', ['n' => $filled]) : __('No empty plan meals to fill.'));
    }

    public function saveGoals(int $messageId, int $card): void
    {
        $user = auth()->user();
        abort_unless($user?->hasRole('customer'), 403);
        $d = $this->card($messageId, $card, 'needs')['data']['daily'];
        $user->customer()->updateOrCreate([], ['calorie_goal' => $d['calories'], 'protein_goal' => $d['protein'], 'carbs_goal' => $d['carbs'], 'fat_goal' => $d['fat']]);
        $this->dispatch('toast', message: __('Saved as your daily goals.'));
    }

    // ---------------------------------------------------------------- helpers

    private function conversation(): ChatbotConversation
    {
        $conv = ChatbotConversation::query()->findOrFail($this->conversationId);
        // A conversation belongs to one user or one browser session.
        abort_unless($conv->user_id ? $conv->user_id === auth()->id() : $conv->session_id === session()->getId(), 403);

        return $conv;
    }

    private function messageModel(int $messageId): ChatbotMessage
    {
        return ChatbotMessage::query()->where('chatbot_conversation_id', $this->conversation()->id)->findOrFail($messageId);
    }

    private function card(int $messageId, int $card, string $type): array
    {
        $c = self::cardsOf($this->messageModel($messageId)->payload ?? [])[$card] ?? null;
        abort_unless($c && $c['type'] === $type, 404);

        return $c;
    }

    private function mealItem(int $messageId, int $card, int $index): array
    {
        $c = self::cardsOf($this->messageModel($messageId)->payload ?? [])[$card] ?? null;
        $item = match ($c['type'] ?? null) {
            'meals' => $c['items'][$index] ?? null,
            'plan' => collect($c['data']['days'])->flatMap(fn ($d) => $d['meals'])->values()[$index] ?? null,
            default => null,
        };
        abort_unless($item, 404);

        return $item;
    }

    /** Cards of a message (older messages stored meal suggestions as "recommendations"). */
    public static function cardsOf(array $payload): array
    {
        if (isset($payload['cards'])) {
            return $payload['cards'];
        }

        return ! empty($payload['recommendations']) ? [['type' => 'meals', 'items' => $payload['recommendations']]] : [];
    }

    private function recipeOf(array $lines): array
    {
        return array_map(fn ($l) => ['ingredient_id' => (int) $l['ingredient_id'], 'amount' => (float) $l['amount']], $lines);
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.chatbot', [
            'messages' => $this->conversation()->messages()->orderBy('id')->get(),
            'aiEnabled' => app(AiAgent::class)->enabled(),
            'isCustomer' => (bool) $user?->hasRole('customer'),
            'activeSub' => $user?->subscriptions()->with('package')->where('status', 'active')->latest()->first(),
        ]);
    }
}
