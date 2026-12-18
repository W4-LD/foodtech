<?php

namespace App\Services\Chatbot;

use App\Models\Ingredient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Optional: uses an AI API (Anthropic or OpenAI) ONLY to understand the
 * request and turn it into structured filters. It never produces meals,
 * ingredients, prices or nutrition; those always come from the database.
 * Returns null on any problem so the rule-based parser takes over.
 */
class AiIntentExtractor
{
    public function enabled(): bool
    {
        return (bool) config('foodtech.ai.api_key') && in_array(config('foodtech.ai.provider'), ['anthropic', 'openai'], true);
    }

    /** @return array{criteria: Criteria, reset: bool}|null */
    public function extract(string $text, Criteria $current): ?array
    {
        if (! $this->enabled()) {
            return null;
        }
        $ingredients = Ingredient::query()->active()->pluck('name', 'id')->all();
        $system = 'You convert a customer message for a healthy meal service into JSON filters. '
            .'Reply with ONLY a JSON object with these keys: target_calories (int|null, kcal per meal), '
            .'min_protein (int|null, grams), max_carbs (int|null, grams; "low carb" = 30), max_fat (int|null, grams), '
            .'max_price_mad (int|null), preferred_proteins (array of: chicken, beef, fish, turkey, egg, tofu), '
            .'excluded_ingredient_ids (array of ids from this list: '.json_encode($ingredients).'), '
            .'vegetarian (bool), reset (bool, true if they want to start over). Use null when not mentioned. '
            .'Never invent meals. Current filters: '.json_encode($current->toArray());

        try {
            $raw = config('foodtech.ai.provider') === 'anthropic' ? $this->anthropic($system, $text) : $this->openai($system, $text);
            if (! $raw || ! preg_match('/\{.*\}/s', $raw, $m)) {
                return null;
            }
            $j = json_decode($m[0], true, 8, JSON_THROW_ON_ERROR);
            $c = Criteria::fromArray([
                'target_calories' => $this->int($j['target_calories'] ?? null, 150, 2000),
                'min_protein' => $this->int($j['min_protein'] ?? null, 5, 200),
                'max_carbs' => $this->int($j['max_carbs'] ?? null, 0, 300),
                'max_fat' => $this->int($j['max_fat'] ?? null, 0, 200),
                'max_price_cents' => ($p = $this->int($j['max_price_mad'] ?? null, 1, 5000)) ? $p * 100 : null,
                'preferred_proteins' => array_values(array_intersect(array_keys(RuleBasedParser::PROTEIN_WORDS), (array) ($j['preferred_proteins'] ?? []))),
                'excluded_ingredient_ids' => array_values(array_intersect(array_keys($ingredients), array_map('intval', (array) ($j['excluded_ingredient_ids'] ?? [])))),
                'vegetarian' => (bool) ($j['vegetarian'] ?? false),
            ]);

            return ['criteria' => $c, 'reset' => (bool) ($j['reset'] ?? false)];
        } catch (\Throwable $e) {
            Log::info('AI intent extraction failed; using rule-based parser', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function anthropic(string $system, string $text): ?string
    {
        $r = Http::timeout(10)->withHeaders([
            'x-api-key' => config('foodtech.ai.api_key'),
            'anthropic-version' => '2023-06-01',
        ])->post(rtrim(config('foodtech.ai.base_url') ?: 'https://api.anthropic.com', '/').'/v1/messages', [
            'model' => config('foodtech.ai.model') ?: 'claude-haiku-5-5',
            'max_tokens' => 400,
            'system' => $system,
            'messages' => [['role' => 'user', 'content' => mb_substr($text, 0, 1000)]],
        ]);

        return $r->successful() ? ($r->json('content.0.text') ?? null) : null;
    }

    private function openai(string $system, string $text): ?string
    {
        $r = Http::timeout(10)->withToken(config('foodtech.ai.api_key'))
            ->post(rtrim(config('foodtech.ai.base_url') ?: 'https://api.openai.com', '/').'/v1/chat/completions', [
                'model' => config('foodtech.ai.model') ?: 'gpt-4o-mini',
                'response_format' => ['type' => 'json_object'],
                'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => mb_substr($text, 0, 1000)]],
            ]);

        return $r->successful() ? ($r->json('choices.0.message.content') ?? null) : null;
    }

    private function int(mixed $v, int $min, int $max): ?int
    {
        return is_numeric($v) ? max($min, min($max, (int) $v)) : null;
    }
}
