<?php

namespace App\Services\Chatbot;

use App\Exceptions\BusinessRuleException;
use App\Models\ChatbotConversation;
use App\Models\Ingredient;
use App\Models\Setting;
use App\Models\User;
use App\Services\Nutrition\NeedsCalculator;
use App\Services\Ordering\Cart;
use App\Services\Ordering\PlateResolver;

/**
 * Nutrition & ordering assistant in Arabic, Darija, French and English.
 *
 * With an AI key, AiAgent converses and calls database tools. Without one
 * (or if the provider fails) a rule-based assistant understands targets,
 * body stats, plan and order requests in the same four languages. Either
 * way, every meal, gram, price and macro comes from the database, and an
 * order is only placed when the customer presses Confirm.
 */
class ChatbotService
{
    /** Bot sentences for the rule-based assistant, per chat language. */
    private const TEXT = [
        'en' => [
            'greet' => "Hi! I'm your FoodTech nutrition assistant. Tell me your targets (e.g. “700 kcal, at least 50 g protein, low carb”) or your stats (“100 kg, 182 cm, I train 4×/week — make me a weekly plan”). Every meal, gram, price and macro comes from our real menu.",
            'ask' => 'I can help you pick a meal or build a plan. Do you have a calorie target, a protein goal, or your weight, height and training days?',
            'none' => 'I understood: :what. Nothing on the menu fits right now (or ingredients are out of stock). Try relaxing one filter.',
            'best' => 'Here are the best matches for :what.',
            'closest' => 'No meal matches everything exactly, so here are the closest options for :what.',
            'tuned' => ' I adjusted some portions to your targets — you can still edit every gram.',
            'needs' => 'Based on your stats, you need about :kcal kcal and :protein g of protein per day (≈ :mkcal kcal and :mprotein g protein per meal).',
            'plan' => 'Here is your :period plan with the :package pack: :meals meals, about :avg kcal and :proteinavg g protein per meal.',
            'proposal' => 'I prepared this order. Check it, then press “Confirm & place order” (cash on delivery, Tangier) or add it to your cart.',
            'balanced' => 'a balanced meal',
            'period_week' => 'weekly', 'period_month' => 'monthly',
            'quick' => ['700 kcal, at least 50 g protein, low carb', '100 kg, 182 cm, I train 4x/week — weekly plan', 'High protein chicken meal', 'Order a salmon bowl'],
            'follow' => ['Make it chicken', 'Make it fish', 'Low carb please', 'Make me a monthly plan', 'Order it', 'Start over'],
        ],
        'fr' => [
            'greet' => 'Bonjour ! Je suis votre assistant nutrition FoodTech. Donnez-moi vos objectifs (ex. « 700 kcal, au moins 50 g de protéines, pauvre en glucides ») ou vos mesures (« 100 kg, 182 cm, je m’entraîne 4 fois par semaine — fais-moi un plan de la semaine »). Chaque plat, gramme, prix et macro vient de notre vrai menu.',
            'ask' => 'Je peux vous aider à choisir un plat ou à créer un plan. Avez-vous un objectif de calories, de protéines, ou votre poids, taille et jours d’entraînement ?',
            'none' => 'J’ai compris : :what. Aucun plat ne correspond pour le moment (ou ingrédients en rupture). Essayez d’assouplir un critère.',
            'best' => 'Voici les meilleurs choix pour :what.',
            'closest' => 'Aucun plat ne correspond parfaitement, voici les options les plus proches pour :what.',
            'tuned' => ' J’ai ajusté certaines portions à vos objectifs — vous pouvez encore modifier chaque gramme.',
            'needs' => 'D’après vos mesures, il vous faut environ :kcal kcal et :protein g de protéines par jour (≈ :mkcal kcal et :mprotein g de protéines par repas).',
            'plan' => 'Voici votre plan :period avec « :package » : :meals repas, environ :avg kcal et :proteinavg g de protéines par repas.',
            'proposal' => 'J’ai préparé cette commande. Vérifiez-la puis appuyez sur « Confirmer et commander » (paiement à la livraison, Tanger) ou ajoutez-la au panier.',
            'balanced' => 'un repas équilibré',
            'period_week' => 'de la semaine', 'period_month' => 'du mois',
            'quick' => ['700 kcal, au moins 50 g de protéines, pauvre en glucides', '100 kg, 182 cm, 4 entraînements par semaine — plan de la semaine', 'Plat poulet riche en protéines', 'Commander un bol au saumon'],
            'follow' => ['Plutôt du poulet', 'Plutôt du poisson', 'Moins de glucides', 'Fais-moi un plan du mois', 'Je commande', 'Recommencer'],
        ],
        'ar' => [
            'greet' => 'مرحباً! أنا مساعدك الغذائي في FoodTech. أخبرني بأهدافك (مثلاً «700 سعرة، 50 غراماً من البروتين على الأقل، قليل النشويات») أو بقياساتك («100 كلغ، 182 سم، أتمرن 4 مرات في الأسبوع — أعد لي برنامج الأسبوع»). كل وجبة وغرام وثمن وقيمة غذائية من قائمتنا الحقيقية.',
            'ask' => 'يمكنني مساعدتك في اختيار وجبة أو إعداد برنامج. هل لديك هدف للسعرات أو للبروتين، أو وزنك وطولك وعدد أيام التمرين؟',
            'none' => 'فهمت: :what. لا توجد وجبة مناسبة حالياً (أو المكونات نفدت). جرّب تخفيف أحد الشروط.',
            'best' => 'هذه أفضل الاختيارات لـ :what.',
            'closest' => 'لا توجد وجبة تطابق كل شيء تماماً، وهذه أقرب الخيارات لـ :what.',
            'tuned' => ' عدّلت بعض الكميات لتناسب أهدافك — ويمكنك تعديل كل غرام.',
            'needs' => 'حسب قياساتك تحتاج حوالي :kcal سعرة و:protein غرام بروتين في اليوم (≈ :mkcal سعرة و:mprotein غرام بروتين في الوجبة).',
            'plan' => 'هذا برنامجك :period مع «:package»: :meals وجبة، حوالي :avg سعرة و:proteinavg غرام بروتين في الوجبة.',
            'proposal' => 'جهزت لك هذا الطلب. راجعه ثم اضغط «تأكيد وإرسال الطلب» (الدفع عند الاستلام، طنجة) أو أضفه إلى السلة.',
            'balanced' => 'وجبة متوازنة',
            'period_week' => 'الأسبوعي', 'period_month' => 'الشهري',
            'quick' => ['700 سعرة، 50 غرام بروتين على الأقل، قليل النشويات', '100 كلغ، 182 سم، أتمرن 4 مرات في الأسبوع — برنامج الأسبوع', 'وجبة دجاج غنية بالبروتين', 'أطلب طبق سلمون'],
            'follow' => ['بالدجاج', 'بالسمك', 'نشويات أقل', 'أعد لي برنامج الشهر', 'أطلبها', 'من جديد'],
        ],
        'darija' => [
            'greet' => 'Salam! Ana l-mosa3id dyal FoodTech. Goul liya chno bghiti (b7al “700 kcal, 50g protein, 9lil carbs”) wla l-9iyasat dyalk (“100 kilo, 1m82, kantmrn 4 merrat f simana — dir liya plan dyal simana”). Ga3 l-wjbat, l-grammat w l-as3ar mn l-menu l-7a9i9i.',
            'ask' => 'Nqder n3awnek tkhtar wjba wla ndir lik plan. 3ndek hadaf dyal calories wla protein, wla 3tini l-wazn, toul w ch7al mn merra kattmrn?',
            'none' => 'Fhemt: :what. Ma kayna 7tta wjba mnasba daba (wla l-mokawinat salaw). Jrrb t-khffef chi chart.',
            'best' => 'Hado a7san l-ikhtiyarat l :what.',
            'closest' => 'Ma kayna wjba katji m9ada 100%, hado a9rab l-ikhtiyarat l :what.',
            'tuned' => ' Beddelt chi kamiyat bach yjiw m3a l-ahdaf dyalk — w t9der tbeddel kol gram.',
            'needs' => '3la 7sab l-9iyasat dyalk, khassk ta9riban :kcal kcal w :protein g protein f nhar (≈ :mkcal kcal w :mprotein g protein f l-wjba).',
            'plan' => 'Hada l-plan :period b l-pack :package: :meals wjba, ta9riban :avg kcal w :proteinavg g protein f l-wjba.',
            'proposal' => 'Wjjedt lik had l-commande. Chouf-ha w dghet 3la l-bouton dyal t-ta2kid (l-khlas 3nd l-wsoul, Tanja) wla zid-ha l l-panier.',
            'balanced' => 'wjba mtwazna',
            'period_week' => 'dyal simana', 'period_month' => 'dyal chhar',
            'quick' => ['700 kcal, 50g protein, 9lil carbs', '100 kilo, 1m82, kantmrn 4 merrat f simana — plan', 'Wjba b djaj fiha protein bzaf', 'Bghit ncommandi salmon bowl'],
            'follow' => ['B djaj', 'B 7out', '9lil carbs', 'Dir liya plan dyal chhar', 'Commandi liya', '3awed mn lowel'],
        ],
    ];

    public function __construct(
        private readonly RuleBasedParser $rules,
        private readonly AiAgent $ai,
        private readonly MealRecommender $recommender,
        private readonly LanguageDetector $detector,
        private readonly NeedsCalculator $needs,
        private readonly PlanBuilder $plans,
        private readonly PlateResolver $resolver,
        private readonly Cart $cart,
    ) {}

    public static function text(string $lang, string $key, array $vars = []): string|array
    {
        $v = self::TEXT[$lang][$key] ?? self::TEXT['en'][$key];
        if (is_array($v)) {
            return $v;
        }
        foreach ($vars as $k => $val) {
            $v = str_replace(':'.$k, (string) $val, $v);
        }

        return $v;
    }

    public function conversation(?int $userId, string $sessionId): ChatbotConversation
    {
        return ChatbotConversation::query()->firstOrCreate(
            $userId ? ['user_id' => $userId] : ['session_id' => $sessionId, 'user_id' => null],
            ['session_id' => $sessionId],
        );
    }

    /** Greets in the interface language. */
    public function greet(ChatbotConversation $conv, ?string $lang = null): void
    {
        if ($conv->messages()->exists()) {
            return;
        }
        $lang ??= app()->getLocale();
        $conv->messages()->create(['role' => 'assistant', 'content' => self::text($lang, 'greet'), 'payload' => ['quick_replies' => self::text($lang, 'quick'), 'lang' => $lang]]);
    }

    public function handle(ChatbotConversation $conv, string $text, ?User $user = null): array
    {
        $text = trim(mb_substr($text, 0, 1000));
        $lang = $this->detector->detect($text);
        $conv->messages()->create(['role' => 'user', 'content' => $text, 'payload' => ['lang' => $lang]]);

        if ($ai = $this->ai->respond($conv, $text, $lang, $user)) {
            $ai['payload']['quick_replies'] = array_slice(self::text($lang, 'follow'), 0, 4);

            return $this->reply($conv, $ai['content'], $ai['payload']);
        }

        return $this->ruleBased($conv, $text, $lang, $user);
    }

    private function ruleBased(ChatbotConversation $conv, string $text, string $lang, ?User $user): array
    {
        $previous = app()->getLocale();
        app()->setLocale(LanguageDetector::uiLocale($lang, $text));
        try {
            return $this->ruleBasedReply($conv, $text, $lang, $user);
        } finally {
            app()->setLocale($previous);
        }
    }

    private function ruleBasedReply(ChatbotConversation $conv, string $text, string $lang, ?User $user): array
    {
        // Darija written in Arabic letters gets the Arabic templates; Latin Darija gets Darija templates.
        if ($lang === 'darija' && preg_match('/\p{Arabic}/u', $text)) {
            $lang = 'ar';
        }
        $memory = $conv->criteria ?? [];
        $parsed = $this->rules->parse($text);
        $criteria = $parsed['reset'] ? $parsed['criteria'] : Criteria::fromArray($memory)->merge($parsed['criteria']);
        if ($user?->customer?->excluded_ingredient_ids) {
            $criteria->excludedIngredientIds = array_values(array_unique([...$criteria->excludedIngredientIds, ...$user->customer->excluded_ingredient_ids]));
        }
        $newStats = $this->rules->stats($text);
        $stats = array_merge($parsed['reset'] ? [] : ($memory['stats'] ?? []), $newStats);
        $intent = $this->rules->intent($text);
        $conv->update(['criteria' => $criteria->toArray() + ['stats' => $stats, 'lang' => $lang]]);

        $cards = [];
        $sentences = [];
        $needs = null;
        if (isset($stats['weight_kg'], $stats['height_cm'])) {
            try {
                $needs = $this->needs->calculate($stats + ['meals_per_day' => 3]);
            } catch (BusinessRuleException $e) {
                $sentences[] = $e->getMessage();
            }
        }
        // Remembered stats keep guiding portions; the needs card is shown when the stats are new.
        if ($needs) {
            if ($newStats !== []) {
                $cards[] = ['type' => 'needs', 'data' => $needs];
                $sentences[] = self::text($lang, 'needs', ['kcal' => $needs['daily']['calories'], 'protein' => $needs['daily']['protein'], 'mkcal' => $needs['per_meal']['calories'], 'mprotein' => $needs['per_meal']['protein']]);
                // Per-meal targets from the stats, unless the customer gave explicit ones.
            }
            $criteria->targetCalories ??= $needs['per_meal']['calories'];
            $criteria->minProtein ??= $needs['per_meal']['protein'];
        }

        if ($intent['plan'] || ($needs && $newStats !== [] && ! $intent['order'])) {
            $package = $intent['package'] ?? (($stats['trainings_per_week'] ?? 0) >= 3 ? 'athlete' : 'customize');
            try {
                $plan = $this->plans->build([
                    'package_type' => $package, 'period' => $intent['period'] ?? 'week', 'meals_per_day' => $intent['meals_per_day'] ?? 2,
                    'calories' => $criteria->targetCalories, 'protein' => $criteria->minProtein, 'carbs' => $criteria->maxCarbs, 'fat' => $criteria->maxFat,
                    'vegetarian' => $criteria->vegetarian, 'exclude_ingredient_ids' => $criteria->excludedIngredientIds, 'preferred_proteins' => $criteria->preferredProteins,
                ]);
                $cards[] = ['type' => 'plan', 'data' => $plan];
                $sentences[] = self::text($lang, 'plan', ['period' => self::text($lang, 'period_'.$plan['period']), 'package' => $plan['package']['name'],
                    'meals' => $plan['meals'], 'avg' => round($plan['average_per_meal']['calories']), 'proteinavg' => round($plan['average_per_meal']['protein'])]);
            } catch (BusinessRuleException $e) {
                $sentences[] = $e->getMessage();
            }
        }

        if (! $cards) {
            if ($criteria->isEmpty() && ! $intent['order']) {
                return $this->reply($conv, self::text($lang, 'ask'), ['quick_replies' => self::text($lang, 'quick'), 'lang' => $lang, 'engine' => 'rules']);
            }
            $recs = $this->recommender->recommend($criteria, 3);
            $what = $this->describe($criteria, $lang);
            if (! $recs) {
                return $this->reply($conv, self::text($lang, 'none', ['what' => $what]), ['quick_replies' => array_slice(self::text($lang, 'follow'), -2), 'lang' => $lang, 'engine' => 'rules']);
            }
            $cards[] = ['type' => 'meals', 'items' => $recs];
            $sentence = self::text($lang, $recs[0]['all_met'] ? 'best' : 'closest', ['what' => $what]);
            if (collect($recs)->contains('tuned', true)) {
                $sentence .= self::text($lang, 'tuned');
            }
            $sentences[] = $sentence;

            if ($intent['order']) {
                $top = $recs[0];
                $recipe = array_map(fn ($l) => ['ingredient_id' => $l['ingredient_id'], 'amount' => $l['amount']], $top['ingredients']);
                $t = $this->resolver->resolve($recipe, $this->cart->adjustmentFor($top['meal_id']));
                $fee = (int) Setting::get('delivery_fee_cents', 0);
                $cards[] = ['type' => 'proposal', 'data' => [
                    'items' => [['meal_id' => $top['meal_id'], 'name' => $top['name'], 'quantity' => 1,
                        'ingredients' => array_map(fn ($l) => ['ingredient_id' => $l['ingredient_id'], 'name' => $l['name'], 'amount' => $l['amount'], 'unit' => $l['unit']], $top['ingredients']),
                        'unit' => ['price' => money($t->priceCents), 'price_cents' => $t->priceCents, 'calories' => round($t->calories), 'protein_g' => round($t->protein, 1), 'carbs_g' => round($t->carbs, 1), 'fat_g' => round($t->fat, 1)],
                        'line_cents' => $t->priceCents]],
                    'subtotal_cents' => $t->priceCents, 'delivery_fee_cents' => $fee, 'total_cents' => $t->priceCents + $fee,
                ]];
                $sentences[] = self::text($lang, 'proposal');
            }
        }

        return $this->reply($conv, implode(' ', $sentences), ['cards' => $cards, 'quick_replies' => array_slice(self::text($lang, 'follow'), 0, 4), 'lang' => $lang, 'engine' => 'rules']);
    }

    private function reply(ChatbotConversation $conv, string $text, array $payload): array
    {
        $payload += ['cards' => [], 'engine' => 'rules'];
        $msg = $conv->messages()->create(['role' => 'assistant', 'content' => $text, 'payload' => $payload]);

        return ['content' => $msg->content, 'payload' => $msg->payload, 'id' => $msg->id];
    }

    /** Short description of the filters, in the chat language (current app locale). */
    public function describe(Criteria $c, string $lang = 'en'): string
    {
        $parts = [];
        if ($c->targetCalories) {
            $parts[] = __('about :n kcal', ['n' => $c->targetCalories]);
        }
        if ($c->minProtein) {
            $parts[] = __('at least :n g protein', ['n' => $c->minProtein]);
        }
        if ($c->maxCarbs !== null) {
            $parts[] = __('at most :n g carbs', ['n' => $c->maxCarbs]);
        }
        if ($c->maxFat !== null) {
            $parts[] = __('at most :n g fat', ['n' => $c->maxFat]);
        }
        if ($c->maxPriceCents) {
            $parts[] = __('under :price', ['price' => money($c->maxPriceCents)]);
        }
        if ($c->preferredProteins) {
            $parts[] = __('with :items', ['items' => implode(' / ', array_map(fn ($p) => mb_strtolower(__(ucfirst($p))), $c->preferredProteins))]);
        }
        if ($c->vegetarian) {
            $parts[] = __('vegetarian');
        }
        if ($c->excludedIngredientIds) {
            $parts[] = __('without :items', ['items' => Ingredient::query()->whereIn('id', $c->excludedIngredientIds)->get()->map(fn ($i) => mb_strtolower($i->localized('name')))->join(', ')]);
        }

        return $parts ? implode(', ', $parts) : self::text($lang, 'balanced');
    }
}
