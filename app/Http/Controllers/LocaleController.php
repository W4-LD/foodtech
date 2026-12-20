<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /** Saves the language choice in the session and, when signed in, on the account. */
    public function __invoke(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('foodtech.locales')), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->saveQuietly();

        return back();
    }
}
