<?php

use App\Support\Hooks;
use App\Support\Settings;
use App\Themes\ThemeManager;

if (! function_exists('setting')) {
    /** A site setting: setting('site.name'). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('theme_asset')) {
    /** The address of a file in the active theme's assets/ folder (or its parent's, when the theme has none). */
    function theme_asset(string $file): string
    {
        return app(ThemeManager::class)->asset($file);
    }
}

if (! function_exists('hook')) {
    /** What modules added to a place in the page. */
    function hook(string $place, array $data = []): string
    {
        return Hooks::render($place, $data);
    }
}

if (! function_exists('themes')) {
    /** The theme manager: themes()->styles(), themes()->active()... */
    function themes(): ThemeManager
    {
        return app(ThemeManager::class);
    }
}
