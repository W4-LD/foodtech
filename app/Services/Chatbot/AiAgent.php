<?php

namespace App\Services\Chatbot;

use App\Models\ChatbotConversation;
use App\Models\User;
use App\Support\DeliveryZone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Multilingual AI assistant (Arabic, Darija, French, English) with tool use.
 * The model converses; every fact about meals, ingredients, prices, grams,
 * macros, plans and orders comes from ChatTools (the real database).
 * Supports Anthropic (Messages API) and OpenAI (Chat Completions) tool calling.
 * Returns null on any provider failure so the rule-based assistant answers.
 */
class AiAgent
{
    public function __construct(private readonly ChatTools $tools) {}

    public function enabled(): bool
    {
        return (bool) config('foodtech.ai.api_key') && in_array(config('foodtech.ai.provider'), ['anthropic', 'openai'], true);
    }

    /** @return array{content: string, payload: array}|null */
    public function respond(ChatbotConversation $conv, string $text, string $lang, ?User $user): ?array
    {
        if (! $this->enabled()) {
            return null;
        }
        $this->tools->forUser($user);
        $history = $conv->messages()->latest('id')->take(12)->get()->reverse()
            ->filter(fn ($m) => trim((string) $m->content) !== '')->map(fn ($m) => ['role' => $m->role === 'user' ? 'user' : 'assistant', 'content' => (string) $m->content])->values()->all();
        // The current user message is already stored; make sure it is last.
        if (! $history || end($history)['content'] !== $text) {
            $history[] = ['role' => 'user', 'content' => $text];
        }
        // Anthropic requires the first message to be from the user.
        while ($history && $history[0]['role'] !== 'user') {
            array_shift($history);
        }

        $previous = app()->getLocale();
        app()->setLocale(LanguageDetector::uiLocale($lang, $text));   // tool results (names) in the conversation language
        try {
            $reply = config('foodtech.ai.provider') === 'anthropic' ? $this->anthropic($history, $lang, $user) : $this->openai($history, $lang, $user);
        } catch (\Throwable $e) {
            Log::warning('AI assistant failed; using the rule-based assistant', ['error' => $e->getMessage()]);
            $reply = null;
        } finally {
            app()->setLocale($previous);
        }
        if ($reply === null || trim($reply) === '') {
            return null;
        }

        return ['content' => trim($reply), 'payload' => ['cards' => $this->tools->cards, 'lang' => $lang, 'engine' => 'ai']];
    }

    private function system(string $lang, ?User $user): string
    {
        $who = $user ? "The customer is signed in as {$user->name}." : 'The customer is a guest (not signed in): they can order without an account; subscriptions need an account.';
        $langName = ['ar' => 'Modern Standard Arabic', 'darija' => 'Moroccan Darija (same script the customer uses: Arabic letters or Latin/Arabizi)', 'fr' => 'French', 'en' => 'English'][$lang] ?? 'the customer’s language';

        return <<<TXT
        You are the FoodTech nutrition and ordering assistant for a healthy-meal delivery service in {$this->zone()}, Morocco. Today is {$this->today()}.
        Reply in {$langName} — always mirror the customer's language and dialect (Arabic, Moroccan Darija, French or English). Keep replies short and friendly.

        STRICT RULES
        - Never invent meals, ingredients, prices, grams, calories or macros. Get every such fact from the tools, and only state numbers that a tool returned.
        - For any custom or modified plate, call calculate_plate or fit_meals_to_targets; for body stats (weight, height, training…), call calculate_nutrition_needs first, then use its per-meal targets.
        - For weekly/monthly plans, call build_meal_plan with the right pack: Athlete for sport / precise macros, Customize for flexible choices, Standard for the simplest option.
        - To order, call propose_order. You cannot place orders: the customer confirms with the “Confirm & place order” button (cash on delivery). Never say an order is placed.
        - Cards with exact details and buttons are shown automatically after tool calls: summarise briefly instead of repeating every gram.
        - Delivery is only within {$this->zone()}. Prices are in MAD (dirham). Payment: cash on delivery.
        - Medical conditions: give general guidance only and suggest seeing a doctor or dietitian.
        {$who}
        TXT;
    }

    private function zone(): string
    {
        return config('foodtech.delivery.zone.name', 'Tangier');
    }

    private function today(): string
    {
        return today()->toDateString();
    }

    // ---------------------------------------------------------------- Anthropic

    private function anthropic(array $messages, string $lang, ?User $user): ?string
    {
        $tools = array_map(fn ($t) => ['name' => $t['name'], 'description' => $t['description'], 'input_schema' => $t['parameters']], $this->tools->definitions());
        $url = rtrim(config('foodtech.ai.base_url') ?: 'https://api.anthropic.com', '/').'/v1/messages';
        for ($round = 0; $round <= config('foodtech.ai.max_tool_rounds', 6); $round++) {
            $r = Http::timeout(config('foodtech.ai.timeout', 30))->withHeaders([
                'x-api-key' => config('foodtech.ai.api_key'), 'anthropic-version' => '2023-06-01',
            ])->post($url, [
                'model' => config('foodtech.ai.model') ?: 'claude-haiku-5-5',
                'max_tokens' => 1200,
                'system' => $this->system($lang, $user),
                'tools' => $tools,
                'messages' => $messages,
            ]);
            if (! $r->successful()) {
                throw new \RuntimeException('Anthropic HTTP '.$r->status());
            }
            $content = $r->json('content') ?? [];
            $toolUses = array_values(array_filter($content, fn ($b) => ($b['type'] ?? '') === 'tool_use'));
            if (! $toolUses) {
                return collect($content)->where('type', 'text')->pluck('text')->implode("\n");
            }
            $messages[] = ['role' => 'assistant', 'content' => $content];
            $messages[] = ['role' => 'user', 'content' => array_map(fn ($u) => [
                'type' => 'tool_result', 'tool_use_id' => $u['id'],
                'content' => json_encode($this->tools->run($u['name'], (array) ($u['input'] ?? [])), JSON_UNESCAPED_UNICODE),
            ], $toolUses)];
        }

        return null;
    }

    // ---------------------------------------------------------------- OpenAI

    private function openai(array $messages, string $lang, ?User $user): ?string
    {
        $tools = array_map(fn ($t) => ['type' => 'function', 'function' => ['name' => $t['name'], 'description' => $t['description'], 'parameters' => $t['parameters']]], $this->tools->definitions());
        $url = rtrim(config('foodtech.ai.base_url') ?: 'https://api.openai.com', '/').'/v1/chat/completions';
        $messages = [['role' => 'system', 'content' => $this->system($lang, $user)], ...$messages];
        for ($round = 0; $round <= config('foodtech.ai.max_tool_rounds', 6); $round++) {
            $r = Http::timeout(config('foodtech.ai.timeout', 30))->withToken(config('foodtech.ai.api_key'))->post($url, [
                'model' => config('foodtech.ai.model') ?: 'gpt-4o-mini',
                'messages' => $messages,
                'tools' => $tools,
            ]);
            if (! $r->successful()) {
                throw new \RuntimeException('OpenAI HTTP '.$r->status());
            }
            $msg = $r->json('choices.0.message') ?? [];
            $calls = $msg['tool_calls'] ?? [];
            if (! $calls) {
                return (string) ($msg['content'] ?? '');
            }
            $messages[] = ['role' => 'assistant', 'content' => $msg['content'] ?? null, 'tool_calls' => $calls];
            foreach ($calls as $call) {
                $args = json_decode($call['function']['arguments'] ?? '{}', true) ?: [];
                $messages[] = ['role' => 'tool', 'tool_call_id' => $call['id'], 'content' => json_encode($this->tools->run($call['function']['name'], $args), JSON_UNESCAPED_UNICODE)];
            }
        }

        return null;
    }
}
