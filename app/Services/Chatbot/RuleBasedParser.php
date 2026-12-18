<?php

namespace App\Services\Chatbot;

use App\Models\Ingredient;

/**
 * Understands nutrition requests without any AI service, in English and
 * French ("700 kcal, at least 50g protein, low carb, no avocado").
 */
class RuleBasedParser
{
    public const PROTEIN_WORDS = [
        'chicken' => ['chicken', 'poulet', 'djaj'],
        'beef' => ['beef', 'boeuf', 'bœuf', 'steak', 'kofta', 'kefta'],
        'fish' => ['fish', 'salmon', 'tuna', 'poisson', 'saumon', 'thon', 'hout'],
        'turkey' => ['turkey', 'dinde'],
        'egg' => ['egg', 'eggs', 'oeuf', 'œuf'],
        'tofu' => ['tofu'],
    ];

    /** @return array{criteria: Criteria, reset: bool} */
    public function parse(string $text): array
    {
        $t = mb_strtolower($text);
        $c = new Criteria;
        $reset = (bool) preg_match('/\b(start over|reset|recommencer|new search)\b/u', $t);

        if (preg_match('/(\d{3,4})\s*(?:k?cal|calories?|kcals?)\b/u', $t, $m)
            || preg_match('/(?:calories?|kcal)\s*(?:of|:|around|about|environ|~)?\s*(\d{3,4})/u', $t, $m)) {
            $c->targetCalories = max(150, min(2000, (int) $m[1]));
        }

        if (preg_match("/(\\d{1,3})\\s*g(?:rams?|r)?\\s*(?:of\\s+|de\\s+|d')?(?:protein|prot[ée]ines?)/u", $t, $m)
            || preg_match('/(?:protein|prot[ée]ines?)\s*(?:of|:|at least|min(?:imum)?|>=?)?\s*(\d{1,3})\s*g?/u', $t, $m)) {
            $c->minProtein = max(5, min(200, (int) $m[1]));
        } elseif (preg_match('/\b(high[- ]protein|riche en prot[ée]ines?|lots of protein|muscle|bulk)\b/u', $t)) {
            $c->minProtein = 40;
        }

        if (preg_match('/(?:under|less than|below|max(?:imum)?|moins de|<=?)\s*(\d{1,3})\s*g?\s*(?:of\s+|de\s+|d\')?(?:carbs?|carbohydrates?|glucides?)/u', $t, $m)
            || preg_match('/(\d{1,3})\s*g\s*(?:of\s+)?(?:carbs?|carbohydrates?|glucides?)\s*(?:max|or less)/u', $t, $m)) {
            $c->maxCarbs = (int) $m[1];
        } elseif (preg_match('/\b(low[- ]?carbs?|keto|faible en glucides|peu de glucides|sans glucides)\b/u', $t)) {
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

        if (preg_match('/\b(vegetarian|veggie|v[ée]g[ée]tarien|vegan|v[ée]gan)\b/u', $t)) {
            $c->vegetarian = true;
        }

        foreach (self::PROTEIN_WORDS as $key => $words) {
            foreach ($words as $w) {
                if (preg_match('/\b'.preg_quote($w, '/').'\b/u', $t) && ! $this->negated($t, $w)) {
                    $c->preferredProteins[] = $key;
                    break;
                }
            }
        }

        $c->excludedIngredientIds = $this->exclusions($t);

        return ['criteria' => $c, 'reset' => $reset];
    }

    /** "no avocado", "without onions", "allergic to nuts", "sans oignon". */
    private function exclusions(string $t): array
    {
        $ids = [];
        if (! preg_match_all('/\b(?:no|without|sans|allergic to|allergique (?:à|a|aux)|avoid|pas de)\s+([a-zà-ÿ\s\-]{3,40}?)(?=[,.;!?]|\band\b|\bet\b|$)/u', $t, $mm)) {
            return [];
        }
        $ingredients = Ingredient::query()->get(['id', 'name', 'slug']);
        foreach ($mm[1] as $phrase) {
            $phrase = trim($phrase);
            foreach ($ingredients as $ing) {
                $name = mb_strtolower($ing->name);
                $stem = rtrim($phrase, 's');
                if (str_contains($name, $stem) || str_contains($stem, rtrim($name, 's'))) {
                    $ids[] = $ing->id;
                }
            }
            if (in_array($phrase, ['nuts', 'nut', 'noix'], true)) {
                $ids = [...$ids, ...$ingredients->filter(fn ($i) => preg_match('/almond|walnut|cashew|peanut|nut/i', $i->name))->pluck('id')->all()];
            }
            if (in_array($phrase, ['dairy', 'lactose', 'laitier'], true)) {
                $ids = [...$ids, ...$ingredients->filter(fn ($i) => preg_match('/feta|cheese|yogurt|yoghurt|milk|parmesan/i', $i->name))->pluck('id')->all()];
            }
        }

        return array_values(array_unique($ids));
    }

    private function negated(string $t, string $word): bool
    {
        return (bool) preg_match('/\b(no|without|sans|pas de|avoid)\s+'.preg_quote($word, '/').'/u', $t);
    }
}
