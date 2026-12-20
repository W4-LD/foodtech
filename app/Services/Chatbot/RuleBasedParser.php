<?php

namespace App\Services\Chatbot;

use App\Models\Ingredient;

/**
 * Understands nutrition requests without any AI service, in English, French,
 * Arabic and Moroccan Darija ("700 kcal, at least 50g protein, low carb, no avocado",
 * "بغيت 600 سعرة بلا أفوكادو", "bghit plan dyal simana, 100kg 182cm, kantmrn 4 f simana").
 */
class RuleBasedParser
{
    public const PROTEIN_WORDS = [
        'chicken' => ['chicken', 'poulet', 'djaj', 'djej', 'دجاج', 'الدجاج', 'جاج'],
        'beef' => ['beef', 'boeuf', 'bœuf', 'steak', 'kofta', 'kefta', 'l7em', 'lhem', 'لحم', 'كفتة', 'الكفتة'],
        'fish' => ['fish', 'salmon', 'tuna', 'poisson', 'saumon', 'thon', 'hout', '7out', 'حوت', 'سمك', 'السمك', 'سلمون', 'تونة'],
        'turkey' => ['turkey', 'dinde', 'ديك رومي', 'بيبي'],
        'egg' => ['egg', 'eggs', 'oeuf', 'œuf', 'bid', 'بيض', 'البيض'],
        'tofu' => ['tofu', 'توفو'],
    ];

    private const ARABIC_DIGITS = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'];

    public static function normalize(string $text): string
    {
        return mb_strtolower(strtr($text, self::ARABIC_DIGITS));
    }

    /**
     * Body stats in any of the four languages, e.g. "100kg, 182cm, trains 4x/week",
     * "1m82 100 kilo kantmrn 4 merrat f simana", "وزني 100 كلغ وطولي 182 سم".
     *
     * @return array{weight_kg?: int, height_cm?: int, age?: int, sex?: string, trainings_per_week?: int, goal?: string}
     */
    public function stats(string $text): array
    {
        $t = self::normalize($text);
        $out = [];
        if (preg_match('/(\d{2,3}(?:[.,]\d)?)\s*(?:kg|kgs|kilos?|kilogrammes?|كلغ|كغ|كيلو|كيلوغرام)/u', $t, $m)) {
            $out['weight_kg'] = (int) round((float) str_replace(',', '.', $m[1]));
        }
        if (preg_match('/(1)[.,m]\s?(\d{2})\s*(?:m\b|cm)?/u', $t, $m) && ! preg_match('/1[.,]\d{2}\s*(?:kg|kilo)/u', $t)) {
            $out['height_cm'] = 100 + (int) $m[2];
        }
        if (preg_match('/(\d{3})\s*(?:cm|centim[eè]tres?|سم|سنتيم)/u', $t, $m)
            || preg_match('/(?:طولي|الطول|طول|height|tall|taille|mesure|je mesure|tooli|toli|tol)\s*:?\s*(?:is|est|de|هو)?\s*(\d{3})/u', $t, $m)) {
            $out['height_cm'] = (int) $m[1];
        }
        if (preg_match('/(\d{1,2})\s*(?:x|fois|times|merrat|mrat|مرات|مرة|f|days?|jours?|أيام|ايام|يام)?\s*(?:\/|par|per|a|in a|each|f|fi|في|ف|فال|f l)?\s*(?:week|semaine|simana|sem|الأسبوع|الاسبوع|أسبوع|اسبوع|سيمانة|السيمانة)/u', $t, $m)) {
            $out['trainings_per_week'] = min(14, (int) $m[1]);
        } elseif (preg_match('/(\d{1,2})\s*(?:entra[iî]nements?|s[ée]ances?|sessions?|workouts?|trainings?|times|fois|حصص|حصة|تداريب|تمارين)\s*(?:x\s*)?(?:\/|par|per|a|each|in a|every|في|ف|فال|f|fi)?\s*(?:week|semaine|simana|sem|الأسبوع|الاسبوع|أسبوع|اسبوع|السيمانة|سيمانة)/u', $t, $m)) {
            $out['trainings_per_week'] = min(14, (int) $m[1]);
        }
        if (preg_match('/(\d{2})\s*(?:ans|years?|yo|y\/o|سنة|عام|3am|sna)/u', $t, $m)) {
            $out['age'] = (int) $m[1];
        }
        if (preg_match('/\b(?:female|woman|femme|fille|mra|bent)\b|امرأة|إمرأة|بنت|انثى|أنثى/u', $t)) {
            $out['sex'] = 'female';
        } elseif (preg_match('/\b(?:male|man|homme|rajel|wld)\b|رجل|ذكر/u', $t)) {
            $out['sex'] = 'male';
        }
        if (preg_match('/lose|perdre|maigrir|minceur|slim|n9es|nn9es|n9ass|ننقص|نقص|تخسيس|إنقاص|انقاص|الرجيم|rejim|régime/u', $t)) {
            $out['goal'] = 'lose';
        } elseif (preg_match('/gain|bulk|masse|muscle|nzid|nkber|نزيد|زيادة|العضلات|عضلات|كتلة/u', $t)) {
            $out['goal'] = 'gain';
        }

        return $out;
    }

    /** @return array{plan: bool, period: ?string, package: ?string, order: bool, meals_per_day: ?int} */
    public function intent(string $text): array
    {
        $t = self::normalize($text);
        $plan = (bool) preg_match('/plan|programme|program|planning|weekly|monthly|week|semaine|mois|mensuel|hebdo|month|simana|chhar|chher|برنامج|خطة|الأسبوع|أسبوع|اسبوع|شهر|الشهر|سيمانة/u', $t);
        $period = preg_match('/month|mois|mensuel|chhar|chher|شهر|الشهر|شهري|30/u', $t) ? 'month' : ($plan ? 'week' : null);
        $package = match (true) {
            (bool) preg_match('/athl|sport|رياضي|athlete/u', $t) => 'athlete',
            (bool) preg_match('/standard|chef|عادي|العادية/u', $t) => 'standard',
            (bool) preg_match('/custom|personnalis|تخصيص/u', $t) => 'customize',
            default => null,
        };
        $order = (bool) preg_match('/\border\b|commander|commande|je prends|ncommandi|n9ad commande|tlob|اطلب|أطلب|نطلب|طلب|كوموند|بغيت ناخد|add to (?:my )?order|place (?:an |the )?order/u', $t);
        $perDay = preg_match('/(?:2|deux|two|joj|زوج|جوج|وجبتين)\s*(?:meals?|repas|wjbat|وجبات|وجبة)?\s*(?:a|per|par|f|في)?\s*(?:day|jour|nhar|اليوم|نهار)/u', $t) ? 2
            : (preg_match('/(?:1|one|un|wahed|واحدة|وجبة واحدة)\s*(?:meal|repas|wjba|وجبة)\s*(?:a|per|par|f|في)?\s*(?:day|jour|nhar|اليوم|نهار)/u', $t) ? 1 : null);

        return ['plan' => $plan, 'period' => $period, 'package' => $package, 'order' => $order, 'meals_per_day' => $perDay];
    }

    /** @return array{criteria: Criteria, reset: bool} */
    public function parse(string $text): array
    {
        $t = self::normalize($text);
        $c = new Criteria;
        $reset = (bool) preg_match('/\b(start over|reset|recommencer|new search|من جديد|3awed)\b|من البداية/u', $t);

        if (preg_match('/(\d{3,4})\s*(?:k?cal|calories?|kcals?)\b/u', $t, $m)
            || preg_match('/(?:calories?|kcal)\s*(?:of|:|around|about|environ|~)?\s*(\d{3,4})/u', $t, $m)
            || preg_match('/(\d{3,4})\s*(?:سعرة|سعرات|كالوري|كالوريز|kalori|calori|كيلو كالوري)/u', $t, $m)) {
            $c->targetCalories = max(150, min(2000, (int) $m[1]));
        }

        if (preg_match("/(\\d{1,3})\\s*g(?:rams?|r)?\\s*(?:of\\s+|de\\s+|d')?(?:protein|prot[ée]ines?)/u", $t, $m)
            || preg_match('/(?:protein|prot[ée]ines?)\s*(?:of|:|at least|min(?:imum)?|>=?)?\s*(\d{1,3})\s*g?/u', $t, $m)
            || preg_match('/(\d{1,3})\s*(?:غ|غرام|ڭرام|gram|g)?\s*(?:من\s*)?(?:ال)?(?:بروتين|بروتينات|brotin|protine)/u', $t, $m)) {
            $c->minProtein = max(5, min(200, (int) $m[1]));
        } elseif (preg_match('/\b(high[- ]protein|riche en prot[ée]ines?|lots of protein|muscle|bulk|bzaf dyal protein|prot[eé]ine? bzaf|fih prot[eé]ine? bzaf)\b|بروتين بزاف|غني بالبروتين|بروتين عالي|بروتين كثير/u', $t)) {
            $c->minProtein = 40;
        }

        if (preg_match('/(?:under|less than|below|max(?:imum)?|moins de|<=?)\s*(\d{1,3})\s*g?\s*(?:of\s+|de\s+|d\')?(?:carbs?|carbohydrates?|glucides?)/u', $t, $m)
            || preg_match('/(\d{1,3})\s*g\s*(?:of\s+)?(?:carbs?|carbohydrates?|glucides?)\s*(?:max|or less)/u', $t, $m)) {
            $c->maxCarbs = (int) $m[1];
        } elseif (preg_match('/\b(low[- ]?carbs?|keto|faible en glucides|peu de glucides|sans glucides|bla carbs|9lil carbs)\b|قليل النشويات|قليلة النشويات|بلا نشويات|بدون نشويات|كيتو|نشويات قليلة/u', $t)) {
            $c->maxCarbs = 30;
        }

        if (preg_match('/(?:under|less than|below|max(?:imum)?|moins de)\s*(\d{1,3})\s*g?\s*(?:of\s+|de\s+|d\')?(?:fats?|lipides?|graisses?)/u', $t, $m)) {
            $c->maxFat = (int) $m[1];
        } elseif (preg_match('/\b(low[- ]fat|faible en gras|light)\b/u', $t)) {
            $c->maxFat = 15;
        }

        if (preg_match('/(?:under|less than|below|max(?:imum)?|moins de|budget(?: of)?)\s*(\d{2,4})\s*(?:mad|dh|dhs|dirhams?)/u', $t, $m)) {
            $c->maxPriceCents = (int) $m[1] * 100;
        }

        if (preg_match('/\b(vegetarian|veggie|v[ée]g[ée]tarien|vegan|v[ée]gan|nabati)\b|نباتي|نباتية/u', $t)) {
            $c->vegetarian = true;
        }

        foreach (self::PROTEIN_WORDS as $key => $words) {
            foreach ($words as $w) {
                $hit = preg_match('/\p{Arabic}/u', $w) ? mb_strpos($t, $w) !== false : preg_match('/\b'.preg_quote($w, '/').'\b/u', $t);
                if ($hit && ! $this->negated($t, $w)) {
                    $c->preferredProteins[] = $key;
                    break;
                }
            }
        }

        $c->excludedIngredientIds = $this->exclusions($t);

        return ['criteria' => $c, 'reset' => $reset];
    }

    /** "no avocado", "without onions", "allergic to nuts", "sans oignon". */
    /** "no avocado", "sans oignon", "بدون أفوكادو", "bla basla", "allergic to nuts". */
    private function exclusions(string $t): array
    {
        $ids = [];
        $trigger = '(?:\\bno|\\bwithout|\\bsans|allergic to|allergique (?:à|a|aux)|\\bavoid|pas de|\\bbla|ma bghitch|بدون|بلا|من غير|بغير|حساسية من|ماعدا)';
        if (! preg_match_all('/'.$trigger.'\\s+([\\p{L}\\s\\-]{2,40}?)(?=[,.;!?،]|\\band\\b|\\bet\\b|\\bw\\b|\\sو|$)/u', $t, $mm)) {
            return [];
        }
        $ingredients = Ingredient::query()->get(['id', 'name', 'slug', 'translations']);
        foreach ($mm[1] as $phrase) {
            $phrase = trim(preg_replace('/^(?:ال)/u', '', trim($phrase)));
            if (mb_strlen($phrase) < 2) {
                continue;
            }
            foreach ($ingredients as $ing) {
                $names = array_filter([mb_strtolower($ing->name), mb_strtolower((string) $ing->localized('name', 'fr')), (string) $ing->localized('name', 'ar')]);
                foreach ($names as $name) {
                    $stem = rtrim($phrase, 's');
                    $bare = preg_replace('/^(?:ال)/u', '', $name);
                    if (str_contains($name, $stem) || str_contains($stem, rtrim($bare, 's'))) {
                        $ids[] = $ing->id;
                        break;
                    }
                }
            }
            if (in_array($phrase, ['nuts', 'nut', 'noix', 'كركاع', 'مكسرات', 'الفواكه الجافة', 'fakya'], true)) {
                $ids = [...$ids, ...$ingredients->filter(fn ($i) => preg_match('/almond|walnut|cashew|peanut|nut/i', $i->name))->pluck('id')->all()];
            }
            if (in_array($phrase, ['dairy', 'lactose', 'laitier', 'laitiers', 'حليب', 'الحليب', 'ألبان', 'لاكتوز'], true)) {
                $ids = [...$ids, ...$ingredients->filter(fn ($i) => preg_match('/feta|cheese|yogurt|yoghurt|milk|parmesan/i', $i->name))->pluck('id')->all()];
            }
        }

        return array_values(array_unique($ids));
    }

    private function negated(string $t, string $word): bool
    {
        return (bool) preg_match('/(?:\\bno|\\bwithout|\\bsans|pas de|\\bavoid|\\bbla|بدون|بلا|من غير)\\s+'.preg_quote($word, '/').'/u', $t);
    }
}
