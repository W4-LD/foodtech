<?php

namespace App\Livewire;

use App\Exceptions\BusinessRuleException;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\SavedMeal;
use App\Services\Chatbot\ChatbotService;
use App\Services\Ordering\Cart;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Nutrition assistant. Suggestions are real menu meals with exact grams.
 * "Add to My Order" only puts a plate in the cart; the customer still
 * reviews and confirms the order at checkout.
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
        app(ChatbotService::class)->handle($this->conversation(), $text);
        $this->dispatch('chat-scrolled');
    }

    public function restart(): void
    {
        $conv = $this->conversation();
        $conv->messages()->delete();
        $conv->update(['criteria' => null]);
        app(ChatbotService::class)->greet($conv);
    }

    public function addToOrder(int $messageId, int $index, Cart $cart): void
    {
        $rec = $this->recommendation($messageId, $index);
        try {
            $cart->add($this->recipeOf($rec), 1, $rec['meal_id'], $rec['name']);
            $this->dispatch('cart-updated');
            $this->dispatch('toast', message: "{$rec['name']} added. Review your order whenever you're ready — nothing is sent until you confirm.");
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function edit(int $messageId, int $index)
    {
        $rec = $this->recommendation($messageId, $index);
        session()->put('builder.prefill', ['meal_id' => $rec['meal_id'], 'name' => $rec['name'], 'ingredients' => $this->recipeOf($rec)]);

        return $this->redirectRoute('order.build');
    }

    public function save(int $messageId, int $index): void
    {
        abort_unless(auth()->user()?->hasRole('customer'), 403);
        $rec = $this->recommendation($messageId, $index);
        SavedMeal::query()->create(['user_id' => auth()->id(), 'meal_id' => $rec['meal_id'], 'name' => $rec['name'], 'ingredients' => $this->recipeOf($rec)]);
        $this->dispatch('toast', message: 'Saved to your meals.');
    }

    private function conversation(): ChatbotConversation
    {
        $conv = ChatbotConversation::query()->findOrFail($this->conversationId);
        // A conversation belongs to one user or one browser session.
        abort_unless($conv->user_id ? $conv->user_id === auth()->id() : $conv->session_id === session()->getId(), 403);

        return $conv;
    }

    private function recommendation(int $messageId, int $index): array
    {
        $msg = ChatbotMessage::query()->where('chatbot_conversation_id', $this->conversation()->id)->findOrFail($messageId);
        $rec = $msg->payload['recommendations'][$index] ?? null;
        abort_unless($rec, 404);

        return $rec;
    }

    private function recipeOf(array $rec): array
    {
        return array_map(fn ($l) => ['ingredient_id' => $l['ingredient_id'], 'amount' => $l['amount']], $rec['ingredients']);
    }

    public function render()
    {
        return view('livewire.chatbot', [
            'messages' => $this->conversation()->messages()->orderBy('id')->get(),
            'aiEnabled' => app(\App\Services\Chatbot\AiIntentExtractor::class)->enabled(),
        ]);
    }
}
