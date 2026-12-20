<?php

use App\Models\Setting;

if (! function_exists('money')) {
    function money(?int $cents, ?string $currency = null, ?string $locale = null): string
    {
        $currency ??= Setting::get('currency', config('foodtech.defaults.currency', 'MAD'));
        $locale ??= app()->getLocale();
        $value = ($cents ?? 0) / 100;
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;
        $number = number_format($value, $decimals, $locale === 'fr' ? ',' : '.', ' ');

        return $number.' '.__($currency, [], $locale);
    }
}

if (! function_exists('is_rtl')) {
    function is_rtl(?string $locale = null): bool
    {
        return (config('foodtech.locales.'.($locale ?? app()->getLocale()).'.dir') ?? 'ltr') === 'rtl';
    }
}

if (! function_exists('phone_international')) {
    /** Moroccan numbers in international form without "+" (0612345678 → 212612345678). */
    function phone_international(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '212'.substr($digits, 1);
        }

        return $digits;
    }
}

if (! function_exists('tel_link')) {
    function tel_link(?string $phone): string
    {
        return 'tel:+'.phone_international($phone);
    }
}

if (! function_exists('wa_link')) {
    function wa_link(?string $phone, ?string $text = null): string
    {
        return 'https://wa.me/'.phone_international($phone).($text ? '?text='.rawurlencode($text) : '');
    }
}

if (! function_exists('grams')) {
    function grams(float|int|string|null $amount, string $unit = 'g'): string
    {
        $a = (float) $amount;
        $txt = fmod($a, 1.0) === 0.0 ? (string) (int) $a : rtrim(rtrim(number_format($a, 2, '.', ''), '0'), '.');

        return $unit === 'g' ? $txt.' '.__('g') : ($unit === 'ml' ? "{$txt} ml" : $txt.' × '.($a == 1 ? __('piece') : __('pieces')));
    }
}

if (! function_exists('broadcast_safely')) {
    /**
     * Fire a real-time event without ever breaking the business action:
     * if the WebSocket server (Reverb) is unreachable, the order is still
     * saved and pages catch up through polling.
     */
    function broadcast_safely(object $event): void
    {
        try {
            event($event);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Broadcast failed: '.$e->getMessage(), ['event' => $event::class]);
        }
    }
}
