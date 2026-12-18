<?php

namespace Tests\Feature;

use App\Livewire\Chatbot;
use App\Models\ChatbotMessage;
use App\Models\Ingredient;
use App\Models\Meal;
use App\Models\Order;
use App\Services\Chatbot\ChatbotService;
use App\Services\Chatbot\RuleBasedParser;
use App\Services\Ordering\Cart;
use App\Services\Ordering\PlateResolver;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    public function test_rule_parser_understands_targets_in_english_and_french(): void
    {
        $p = app(RuleBasedParser::class);
        $c = $p->parse('I want 700 kcal with at least 50g protein, low carb, no avocado')['criteria'];
        $this->assertSame(700, $c->targetCalories);
        $this->assertSame(50, $c->minProtein);
        $this->assertSame(30, $c->maxCarbs);
        $this->assertSame([Ingredient::query()->where('slug', 'avocado')->value('id')], $c->excludedIngredientIds);

        $f = $p->parse('Je veux 600 calories, 45g de protéines, poulet, moins de 40g de glucides')['criteria'];
        $this->assertSame(600, $f->targetCalories);
        $this->assertSame(45, $f->minProtein);
        $this->assertSame(40, $f->maxCarbs);
        $this->assertSame(['chicken'], $f->preferredProteins);

        $v = $p->parse('vegetarian, no chicken, allergic to nuts')['criteria'];
        $this->assertTrue($v->vegetarian);
        $this->assertSame([], $v->preferredProteins);
        $this->assertContains(Ingredient::query()->where('slug', 'almonds')->value('id'), $v->excludedIngredientIds);
    }

    public function test_recommendations_are_real_meals_with_recomputable_numbers(): void
    {
        $bot = app(ChatbotService::class);
        $r = $bot->handle($bot->conversation(null, 'sess-a'), '700 kcal, at least 50g protein, low carb, no avocado');
        $recs = $r['payload']['recommendations'];
        $this->assertNotEmpty($recs);
        $avocado = Ingredient::query()->where('slug', 'avocado')->value('id');
        foreach ($recs as $rec) {
            $meal = Meal::query()->findOrFail($rec['meal_id']);   // exists in the database
            $this->assertSame($meal->name, $rec['name']);
            $recipe = array_map(fn ($l) => ['ingredient_id' => $l['ingredient_id'], 'amount' => $l['amount']], $rec['ingredients']);
            $this->assertNotContains($avocado, array_column($recipe, 'ingredient_id'));
            // Price and nutrition match a fresh calculation from the database (strict = within allowed grams).
            $t = app(PlateResolver::class)->resolve($recipe, $meal->price_adjustment_cents);
            $this->assertSame($t->priceCents, $rec['totals']['price_cents']);
            $this->assertEqualsWithDelta($t->calories, $rec['totals']['calories'], 0.01);
        }
        $this->assertTrue($recs[0]['all_met']);
        $this->assertGreaterThanOrEqual(50, $recs[0]['totals']['protein']);
        $this->assertLessThanOrEqual(30, $recs[0]['totals']['carbs']);
    }

    public function test_follow_ups_keep_context_and_vague_messages_get_a_question(): void
    {
        $bot = app(ChatbotService::class);
        $conv = $bot->conversation(null, 'sess-b');
        $r = $bot->handle($conv, 'hello');
        $this->assertArrayNotHasKey('recommendations', $r['payload']);
        $this->assertStringContainsString('calorie', $r['content']);

        $bot->handle($conv, 'around 500 kcal');
        $r = $bot->handle($conv, 'make it fish');
        $this->assertSame(500, $conv->fresh()->criteria['target_calories']);
        $this->assertSame(['fish'], $conv->fresh()->criteria['preferred_proteins']);
        $this->assertMatchesRegularExpression('/salmon|tuna|shrimp/i', $r['payload']['recommendations'][0]['name']);
    }

    public function test_add_to_order_only_fills_the_cart_never_places_an_order(): void
    {
        $c = Livewire::test(Chatbot::class)->call('send', 'high protein chicken meal');
        $msg = ChatbotMessage::query()->where('role', 'assistant')->latest('id')->first();
        $c->call('addToOrder', $msg->id, 0);
        $this->assertCount(1, app(Cart::class)->items());
        $this->assertSame(0, Order::query()->count());

        $c->call('edit', $msg->id, 0)->assertRedirect(route('order.build'));
        $this->assertSame($msg->payload['recommendations'][0]['name'], session('builder.prefill.name'));
    }

    public function test_conversations_are_private(): void
    {
        $bot = app(ChatbotService::class);
        $other = $bot->conversation(null, 'someone-else');
        $bot->handle($other, '500 kcal');
        $msg = $other->messages()->where('role', 'assistant')->latest('id')->first();
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(Chatbot::class)->call('addToOrder', $msg->id, 0);
    }

    public function test_ai_is_used_only_for_understanding_and_falls_back_to_rules(): void
    {
        config(['foodtech.ai.provider' => 'anthropic', 'foodtech.ai.api_key' => 'test-key']);
        // The AI answers with filters only — even if it "invents" an ingredient id, it is discarded.
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push(['content' => [['type' => 'text', 'text' => '{"target_calories":650,"min_protein":40,"max_carbs":null,"max_fat":null,"max_price_mad":null,"preferred_proteins":["beef","dragon"],"excluded_ingredient_ids":[99999],"vegetarian":false,"reset":false}']]])
            ->push('provider error', 500)]);
        $bot = app(ChatbotService::class);
        $conv = $bot->conversation(null, 'sess-ai');
        $r = $bot->handle($conv, 'something hearty with beef');
        $this->assertSame(650, $conv->fresh()->criteria['target_calories']);
        $this->assertSame(['beef'], $conv->fresh()->criteria['preferred_proteins']);
        $this->assertSame([], $conv->fresh()->criteria['excluded_ingredient_ids']);
        $this->assertNotNull(Meal::query()->find($r['payload']['recommendations'][0]['meal_id']));
        Http::assertSentCount(1);

        // Provider down (second response is a 500) → rule-based parser answers instead.
        $conv2 = $bot->conversation(null, 'sess-ai-2');
        $bot->handle($conv2, '800 kcal');
        $this->assertSame(800, $conv2->fresh()->criteria['target_calories']);
    }
}
