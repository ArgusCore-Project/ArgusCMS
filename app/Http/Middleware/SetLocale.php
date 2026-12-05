<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;

/** The visitor's language: their own choice (kept in the session), else the site's. */
class SetLocale
{
    public static function available(): array
    {
        $found = ['en' => 'English'];
        foreach (glob(lang_path('*.json')) ?: [] as $file) {
            $code = basename($file, '.json');
            $found[$code] = (function_exists('locale_get_display_language') ? locale_get_display_language($code, $code) : '') ?: $code;
        }
        return $found;
    }

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->hasSession() ? $request->session()->get('locale') : null;
        $locale = is_string($locale) && isset(self::available()[$locale]) ? $locale : (string) Settings::get('site.locale', 'en');
        app()->setLocale($locale);
        return $next($request);
    }
}
