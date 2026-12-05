<?php

namespace App\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * What a module's service provider extends. By folder, with nothing to write:
 *   routes/web.php            its pages (web middleware)
 *   resources/views           its views, as <slug>::name (a theme overrides them in views/modules/<slug>/)
 *   lang/<locale>.json        its translations
 *   database/migrations       its tables (run when the module is switched on)
 *   src/Filament/Resources    its admin pages (and src/Filament/Pages)
 * Everything else (menu entries, hooks, settings defaults, a game driver) goes in start().
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public Module $module;

    public function boot(): void
    {
        $module = $this->module;
        if (is_dir($module->path('resources/views'))) {
            $this->loadViewsFrom($module->path('resources/views'), $module->slug);
        }
        if (is_dir($module->path('lang'))) {
            $this->loadJsonTranslationsFrom($module->path('lang'));
        }
        if (is_dir($module->path('database/migrations'))) {
            $this->loadMigrationsFrom($module->path('database/migrations'));
        }
        if (is_file($module->path('routes/web.php'))) {
            Route::middleware('web')->group($module->path('routes/web.php'));
            // A module switched on in the middle of a request: its named routes must be findable at once
            Route::getRoutes()->refreshNameLookups();
            Route::getRoutes()->refreshActionLookups();
        }
        $this->start();
    }

    /** Menu entries, hooks, settings defaults... */
    protected function start(): void {}
}
