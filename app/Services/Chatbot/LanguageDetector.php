<?php

namespace App\Services\Chatbot;

/**
 * Guesses the language of a chat message: Arabic (fusha), Moroccan Darija
 * (Arabic or Latin script), French or English.
 */
class LanguageDetector
{
    private const DARIJA_LATIN = ['bghit', 'bghina', 'wach', 'wakha', 'chno', 'chnou', 'kifach', 'bzaf', 'dyal', 'dial', 'smiya', 'ana ', 'nta ', 'nti ', 'mzyan', 'mzian', 'safi', 'daba', 'ghir', 'bla ', 'chi ', 'kanbghi', 'kantmrn', 'kantmren', 'kanakoul', 'nakoul', 'n9es', 'nn9es', 'nzid', 'kilo', 'hna', 'fin ', 'imta', 'chhal', 'ch7al', '3afak', 'afak', '9alil', 'b7al', 'wahed', 'joj', 'f simana', 'f l7erf'];

    private const DARIJA_ARABIC = ['بغيت', 'واش', 'شنو', 'كيفاش', 'بزاف', 'ديال', 'دابا', 'غير', 'بلا', 'شي', 'كنبغي', 'كنتمرن', 'كناكل', 'مزيان', 'صافي', 'شحال', 'عافاك', 'فين', 'إمتا', 'نقص', 'نزيد', 'الكيلو', 'سيمانة', 'فالسيمانة', 'جوج'];

    private const FRENCH = ['je ', 'j\'', 'veux', 'voudrais', 'repas', 'semaine', 'mois', 'avec', 'sans', 'protéines', 'proteines', 'glucides', 'lipides', 'bonjour', 'salut', 'pour', 'combien', 'commande', 'poids', 'taille', 'fois', 'perdre', 'prise de masse', 'plat', 'merci', 'est-ce', 'quel', 'des ', 'une ', 'le ', 'la ', 'les '];

    /** @return string ar | darija | fr | en */
    public function detect(string $text): string
    {
        $t = ' '.mb_strtolower($text).' ';
        if (preg_match('/\p{Arabic}/u', $t)) {
            foreach (self::DARIJA_ARABIC as $w) {
                if (mb_strpos($t, $w) !== false) {
                    return 'darija';
                }
            }

            return 'ar';
        }
        $darija = 0;
        foreach (self::DARIJA_LATIN as $w) {
            if (str_contains($t, $w)) {
                $darija++;
            }
        }
        // Arabizi digits used as letters (3, 7, 9) inside words are a strong Darija signal.
        if (preg_match('/\b[a-z]*[379][a-z]+\b/u', $t)) {
            $darija++;
        }
        if ($darija >= 2 || ($darija === 1 && mb_strlen(trim($t)) < 25)) {
            return 'darija';
        }
        $fr = 0;
        foreach (self::FRENCH as $w) {
            if (str_contains($t, $w)) {
                $fr++;
            }
        }

        return $fr >= 2 || preg_match('/[éèêàçùœ]/u', $t) ? 'fr' : 'en';
    }

    /** Interface locale best suited to a chat language (Darija → Arabic UI strings). */
    public static function uiLocale(string $lang, string $text = ''): string
    {
        // Darija typed in Latin letters mixes French words: show menu names in French.
        if ($lang === 'darija' && $text !== '' && ! preg_match('/\p{Arabic}/u', $text)) {
            return 'fr';
        }

        return match ($lang) {
            'ar', 'darija' => 'ar',
            'fr' => 'fr',
            default => 'en',
        };
    }
}
