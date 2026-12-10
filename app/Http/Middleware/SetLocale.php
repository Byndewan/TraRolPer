<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa antarmuka: ?lang=id|en disimpan di sesi; selain itu pakai pilihan sesi
 * atau APP_LOCALE. Konten dari database (paket, artikel, dll.) tetap satu bahasa.
 */
class SetLocale
{
    public const SUPPORTED = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->query('lang');
        if (is_string($lang) && in_array($lang, self::SUPPORTED, true)) {
            $request->session()->put('locale', $lang);
        }

        $locale = $request->session()->get('locale', config('app.locale'));
        if (in_array($locale, self::SUPPORTED, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
