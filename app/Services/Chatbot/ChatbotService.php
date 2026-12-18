<?php

namespace App\Services\Chatbot;

use App\Models\ChatbotConversation;
use App\Models\Ingredient;

/**
 * Nutrition assistant. Understands the request (AI if configured, rules
 * otherwise), keeps the filters across the conversation, asks a follow-up
 * question when it has nothing to go on, and recommends real meals.
 * It never places an order: the customer always confirms.
 */
class ChatbotService
{
    public const QUICK_REPLIES = [
        '700 kcal, at least 50 g protein, low carb',
        'High protein chicken meal',
        'Around 500 kcal, low fat',
        'Vegetarian, under 600 kcal',
    ];

    public function __construct(
        private readonly RuleBasedParser $rules,
        private readonly AiIntentExtractor $ai,
        private readonly MealRecommender $recommender,
    ) {}

    public function conversation(?int $userId, string $sessionId): ChatbotConversation
    {
        return ChatbotConversation::query()->firstOrCreate(
            $userId ? ['user_id' => $userId] : ['session_id' => $sessionId, 'user_id' => null],
            ['session_id' => $sessionId],
        );
    }

    public function greet(ChatbotConversation $conv): void
    {
        if ($conv->messages()->exists()) {
            return;
        }
        $conv->messages()->create([
            'role' => 'assistant',
            'content' => "Hi! I'm your nutrition assistant. Tell me your targets — for example “700 kcal, at least 50 g protein, low carb” — and I'll find matching meals from our menu, with exact grams, macros and price.",
            'payload' => ['quick_replies' => self::QUICK_REPLIES],
        ]);
    }

    public function handle(ChatbotConversation $conv, string $text): array
    {
        $text = trim(mb_substr($text, 0, 1000));
        $conv->messages()->create(['role' => 'user', 'content' => $text]);

        $current = Criteria::fromArray($conv->criteria);
        $parsed = $this->ai->extract($text, $current) ?? $this->rules->parse($text);
        $criteria = $parsed['reset'] ? $parsed['criteria'] : $current->merge($parsed['criteria']);
        $conv->update(['criteria' => $criteria->toArray()]);

        if ($criteria->isEmpty()) {
            return $this->reply($conv, "I can help you pick a meal. Do you have a calorie target? Do you prefer chicken, beef or fish? Any ingredients to avoid?", [
                'quick_replies' => ['Around 500 kcal', 'Around 700 kcal', 'Low carb', 'Chicken', 'Fish', 'Surprise me'],
            ]);
        }

        $recs = $this->recommender->recommend($criteria, 3);
        $understood = $this->describe($criteria);
        if (! $recs) {
            return $this->reply($conv, "I understood: {$understood}. Unfortunately nothing on today's menu fits those filters (or the ingredients are out of stock). Try relaxing one of them.", [
                'quick_replies' => ['Start over', 'Any protein is fine', 'Remove the budget'],
            ]);
        }

        $intro = $recs[0]['all_met']
            ? "Here are the best matches for {$understood}."
            : "No meal matches everything exactly, so here are the closest options for {$understood}.";
        if (collect($recs)->contains('tuned', true)) {
            $intro .= ' I adjusted some portions to fit your targets — you can still edit every gram before adding.';
        }
        $follow = $criteria->preferredProteins ? [] : ['Make it chicken', 'Make it fish'];
        if ($criteria->maxCarbs === null) {
            $follow[] = 'Low carb please';
        }
        $follow[] = 'Start over';

        return $this->reply($conv, $intro, ['recommendations' => $recs, 'quick_replies' => array_slice($follow, 0, 4)]);
    }

    private function reply(ChatbotConversation $conv, string $text, array $payload): array
    {
        $msg = $conv->messages()->create(['role' => 'assistant', 'content' => $text, 'payload' => $payload]);

        return ['content' => $msg->content, 'payload' => $msg->payload];
    }

    public function describe(Criteria $c): string
    {
        $parts = [];
        if ($c->targetCalories) {
            $parts[] = "about {$c->targetCalories} kcal";
        }
        if ($c->minProtein) {
            $parts[] = "at least {$c->minProtein} g protein";
        }
        if ($c->maxCarbs !== null) {
            $parts[] = "at most {$c->maxCarbs} g carbs";
        }
        if ($c->maxFat !== null) {
            $parts[] = "at most {$c->maxFat} g fat";
        }
        if ($c->maxPriceCents) {
            $parts[] = 'under '.money($c->maxPriceCents);
        }
        if ($c->preferredProteins) {
            $parts[] = 'with '.implode(' or ', $c->preferredProteins);
        }
        if ($c->vegetarian) {
            $parts[] = 'vegetarian';
        }
        if ($c->excludedIngredientIds) {
            $parts[] = 'without '.Ingredient::query()->whereIn('id', $c->excludedIngredientIds)->pluck('name')->map(fn ($n) => mb_strtolower($n))->join(', ');
        }

        return $parts ? implode(', ', $parts) : 'a balanced meal';
    }
}
