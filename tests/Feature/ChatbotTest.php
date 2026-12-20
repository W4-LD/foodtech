<?php

namespace Tests\Feature;

use App\Livewire\Chatbot;
use App\Models\ChatbotMessage;
use App\Models\Ingredient;
use App\Models\Meal;
use App\Models\Order;
use App\Services\Chatbot\ChatbotService;
use App\Services\Chatbot\LanguageDetector;
use App\Services\Chatbot\PlanBuilder;
use App\Services\Chatbot\RuleBasedParser;
use App\Services\Nutrition\NeedsCalculator;
use App\Services\Ordering\Cart;
use App\Services\Ordering\PlateResolver;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    public function test_rule_parser_understands_targets_in_english_french_and_arabic(): void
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

        $a = $p->parse('بغيت ٧٠٠ سعرة و 50 غرام بروتين بالدجاج')['criteria'];
        $this->assertSame(700, $a->targetCalories);
        $this->assertSame(50, $a->minProtein);
        $this->assertSame(['chicken'], $a->preferredProteins);

        $v = $p->parse('vegetarian, no chicken, allergic to nuts')['criteria'];
        $this->assertTrue($v->vegetarian);
        $this->assertSame([], $v->preferredProteins);
        $this->assertContains(Ingredient::query()->where('slug', 'almonds')->value('id'), $v->excludedIngredientIds);
    }

    public function test_language_detection_covers_arabic_darija_french_and_english(): void
    {
        $d = app(LanguageDetector::class);
        $this->assertSame('en', $d->detect('I want a high protein meal'));
        $this->assertSame('fr', $d->detect('Je veux un repas riche en protéines'));
        $this->assertSame('ar', $d->detect('أريد وجبة غنية بالبروتين'));
        $this->assertSame('darija', $d->detect('bghit chi makla fiha protein bzaf'));
        $this->assertSame('darija', $d->detect('بغيت شي ماكلة فيها بروتين بزاف'));
    }

    public function test_stats_give_needs_and_a_real_weekly_plan(): void
    {
        $s = app(RuleBasedParser::class)->stats('100kg, 182cm, trains 4x/week');
        $this->assertSame([100.0, 182.0, 4], [(float) $s['weight_kg'], (float) $s['height_cm'], $s['trainings_per_week']]);

        $n = app(NeedsCalculator::class)->calculate(['weight_kg' => 100, 'height_cm' => 182, 'age' => 30, 'sex' => 'male', 'trainings_per_week' => 4, 'goal' => 'maintain']);
        // Mifflin-St Jeor: 10·100 + 6.25·182 − 5·30 + 5 = 1992.5 kcal; × 1.55 activity.
        $this->assertEqualsWithDelta(1993, $n['bmr'], 1);
        $this->assertEqualsWithDelta(1992.5 * 1.55, $n['tdee'], 2);
        // 2 g/kg for 3+ trainings a week, on a reference weight because BMI is just over 30.
        $this->assertSame(30.2, $n['bmi']);
        $this->assertEqualsWithDelta(166, $n['daily']['protein'], 2);
        $lean = app(NeedsCalculator::class)->calculate(['weight_kg' => 80, 'height_cm' => 182, 'trainings_per_week' => 4]);
        $this->assertSame(160, $lean['daily']['protein']);

        $plan = app(PlanBuilder::class)->build(['package_type' => 'athlete', 'period' => 'week', 'meals_per_day' => 2,
            'calories' => $n['per_meal']['calories'], 'protein' => $n['per_meal']['protein']]);
        $this->assertCount(7, $plan['days']);
        $this->assertSame(14, $plan['meals']);
        foreach ($plan['days'] as $day) {
            foreach ($day['meals'] as $m) {
                $meal = Meal::query()->findOrFail($m['meal_id']);   // only real meals
                $recipe = array_map(fn ($l) => ['ingredient_id' => $l['ingredient_id'], 'amount' => $l['amount']], $m['ingredients']);
                $t = app(PlateResolver::class)->resolve($recipe, $meal->price_adjustment_cents);
                $this->assertEqualsWithDelta($t->calories, $m['totals']['calories'], 0.01);   // macros recomputable from the database
            }
        }
    }

    public function test_remembered_stats_guide_a_later_order_without_repeating_the_plan(): void
    {
        $bot = app(ChatbotService::class);
        $conv = $bot->conversation(null, 'sess-stats');
        $first = $bot->handle($conv, 'وزني 100 كيلو وطولي 182 وكنتدرب 4 مرات فالسيمانة، بغيت برنامج أسبوعي');
        $this->assertSame(['needs', 'plan'], array_column($first['payload']['cards'], 'type'));

        $next = $bot->handle($conv, 'bghit ncommandi chi plat fih protein bzaf b djaj');
        $this->assertSame('darija', $next['payload']['lang']);
        $this->assertSame(['meals', 'proposal'], array_column($next['payload']['cards'], 'type'));
        $this->assertGreaterThanOrEqual(50, $next['payload']['cards'][0]['items'][0]['totals']['protein']);   // per-meal need from the stats
    }

    public function test_recommendations_are_real_meals_with_recomputable_numbers(): void
    {
        $bot = app(ChatbotService::class);
        $r = $bot->handle($bot->conversation(null, 'sess-a'), '700 kcal, at least 50g protein, low carb, no avocado');
        $recs = collect($r['payload']['cards'])->firstWhere('type', 'meals')['items'];
        $this->assertNotEmpty($recs);
        $avocado = Ingredient::query()->where('slug', 'avocado')->value('id');
        foreach ($recs as $rec) {
            $meal = Meal::query()->findOrFail($rec['meal_id']);
            $recipe = array_map(fn ($l) => ['ingredient_id' => $l['ingredient_id'], 'amount' => $l['amount']], $rec['ingredients']);
            $this->assertNotContains($avocado, array_column($recipe, 'ingredient_id'));
            $t = app(PlateResolver::class)->resolve($recipe, $meal->price_adjustment_cents);
            $this->assertSame($t->priceCents, $rec['totals']['price_cents']);
            $this->assertEqualsWithDelta($t->calories, $rec['totals']['calories'], 0.01);
        }
        $this->assertTrue($recs[0]['all_met']);
        $this->assertGreaterThanOrEqual(50, $recs[0]['totals']['protein']);
    }

    public function test_follow_ups_keep_context_and_answer_in_the_customers_language(): void
    {
        $bot = app(ChatbotService::class);
        $conv = $bot->conversation(null, 'sess-b');
        $r = $bot->handle($conv, 'hello');
        $this->assertEmpty($r['payload']['cards']);

        $bot->handle($conv, 'around 500 kcal');
        $r = $bot->handle($conv, 'make it fish');
        $this->assertSame(500, $conv->fresh()->criteria['target_calories']);
        $this->assertMatchesRegularExpression('/salmon|tuna|shrimp/i', $r['payload']['cards'][0]['items'][0]['name']);

        $r = $bot->handle($bot->conversation(null, 'sess-ar'), 'أريد 600 سعرة');
        $this->assertSame('ar', $r['payload']['lang']);
        $this->assertMatchesRegularExpression('/\p{Arabic}/u', $r['content']);
    }

    public function test_add_to_order_only_fills_the_cart_never_places_an_order(): void
    {
        $c = Livewire::test(Chatbot::class)->call('send', 'high protein chicken meal');
        $msg = ChatbotMessage::query()->where('role', 'assistant')->latest('id')->first();
        $c->call('addToOrder', $msg->id, 0, 0);
        $this->assertCount(1, app(Cart::class)->items());
        $this->assertSame(0, Order::query()->count());

        $c->call('edit', $msg->id, 0, 0)->assertRedirect(route('order.build'));
        $this->assertSame($msg->payload['cards'][0]['items'][0]['name'], session('builder.prefill.name'));
    }

    public function test_order_proposal_is_placed_only_when_the_customer_confirms(): void
    {
        $customer = $this->user('customer');
        $c = Livewire::actingAs($customer)->test(Chatbot::class)->call('send', 'order a high protein chicken meal');
        $msg = ChatbotMessage::query()->where('role', 'assistant')->latest('id')->first();
        $index = collect($msg->payload['cards'])->search(fn ($card) => $card['type'] === 'proposal');
        $this->assertNotFalse($index);
        $this->assertSame(0, Order::query()->count());   // proposing never orders

        $c->call('placeProposal', $msg->id, $index);
        $order = Order::query()->sole();
        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame($msg->payload['cards'][$index]['data']['total_cents'], $order->total_cents);

        $c->call('placeProposal', $msg->id, $index);   // pressing twice does not order twice
        $this->assertSame(1, Order::query()->count());
    }

    public function test_conversations_are_private(): void
    {
        $bot = app(ChatbotService::class);
        $other = $bot->conversation(null, 'someone-else');
        $bot->handle($other, '500 kcal');
        $msg = $other->messages()->where('role', 'assistant')->latest('id')->first();
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(Chatbot::class)->call('addToOrder', $msg->id, 0, 0);
    }

    public function test_ai_agent_uses_database_tools_and_falls_back_to_rules(): void
    {
        config(['foodtech.ai.provider' => 'anthropic', 'foodtech.ai.api_key' => 'test-key']);
        $meal = Meal::query()->where('slug', 'classic-chicken-rice-bowl')->firstOrFail();
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            // 1) the model asks for real data
            ->push(['stop_reason' => 'tool_use', 'content' => [['type' => 'tool_use', 'id' => 'tu_1', 'name' => 'search_menu', 'input' => ['query' => 'chicken']]]])
            // 2) then proposes an order with a real meal id
            ->push(['stop_reason' => 'tool_use', 'content' => [['type' => 'tool_use', 'id' => 'tu_2', 'name' => 'propose_order', 'input' => ['items' => [['meal_id' => $meal->id, 'quantity' => 2]]]]]])
            // 3) and answers in Darija
            ->push(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Wajdt lik l-commande, brk 3la Confirm.']]])
            ->push('provider error', 500)]);

        $bot = app(ChatbotService::class);
        $r = $bot->handle($bot->conversation(null, 'sess-ai'), 'bghit 2 dyal chicken bowl');
        $this->assertSame('ai', $r['payload']['engine']);
        $proposal = collect($r['payload']['cards'])->firstWhere('type', 'proposal')['data'];
        $this->assertSame(2, $proposal['items'][0]['quantity']);
        $this->assertSame($meal->id, $proposal['items'][0]['meal_id']);
        $this->assertSame(0, Order::query()->count());   // the AI cannot place orders

        // The tool results sent back to the model came from the database.
        Http::assertSent(fn (Request $req) => str_contains(json_encode($req->data()['messages'] ?? []), 'tool_result')
            && str_contains(json_encode($req->data()['messages']), '"meal_id":'.$meal->id));

        // Provider down → the rule-based assistant answers instead.
        $conv2 = $bot->conversation(null, 'sess-ai-2');
        $r2 = $bot->handle($conv2, '800 kcal');
        $this->assertSame('rules', $r2['payload']['engine']);
        $this->assertSame(800, $conv2->fresh()->criteria['target_calories']);
    }
}
