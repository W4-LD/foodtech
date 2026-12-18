<?php

use App\Models\Setting;

if (! function_exists('money')) {
    function money(?int $cents, ?string $currency = null): string
    {
        $currency ??= Setting::get('currency', config('foodtech.defaults.currency', 'MAD'));
        $value = ($cents ?? 0) / 100;

        return number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2, '.', ' ').' '.$currency;
    }
}

if (! function_exists('grams')) {
    function grams(float|int|string|null $amount, string $unit = 'g'): string
    {
        $a = (float) $amount;
        $txt = fmod($a, 1.0) === 0.0 ? (string) (int) $a : rtrim(rtrim(number_format($a, 2, '.', ''), '0'), '.');

        return $unit === 'g' ? "{$txt} g" : ($unit === 'ml' ? "{$txt} ml" : $txt.' × '.($a == 1 ? 'piece' : 'pieces'));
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
