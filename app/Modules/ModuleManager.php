<?php

namespace App\Modules;

use App\Support\PackageZip;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/**
 * Modules are folders in modules/, each with a module.json. Which ones are switched on is kept in
 * storage/app/modules.json (a file: it is needed before the database is). A switched-on module's classes are
 * loaded from its src/ folder (namespace Modules\<Name>) and its service provider is registered like a package's.
 */
class ModuleManager
{
    /** @var array<string, Module>|null */
    private ?array $modules = null;

    /** @var array<string, bool> */
    private array $started = [];

    public function __construct(private Application $app) {}

    public function root(): string
    {
        return base_path('modules');
    }

    private function stateFile(): string
    {
        return config('argus.modules_state') ?: storage_path('app/modules.json');
    }

    /** @return string[] */
    private function enabledSlugs(): array
    {
        $data = json_decode((string) @file_get_contents($this->stateFile()), true);
        return array_values(array_filter((array) ($data['enabled'] ?? []), 'is_string'));
    }

    private function save(array $slugs): void
    {
        file_put_contents($this->stateFile(), json_encode(['enabled' => array_values(array_unique($slugs))], JSON_PRETTY_PRINT));
        $this->modules = null;
    }

    /** @return array<string, Module> every module in modules/, by slug */
    public function all(): array
    {
        if ($this->modules === null) {
            $this->modules = [];
            $enabled = $this->enabledSlugs();
            foreach (glob($this->root().'/*', GLOB_ONLYDIR) ?: [] as $dir) {
                if ($module = Module::read($dir)) {
                    $module->enabled = in_array($module->slug, $enabled, true);
                    $this->modules[$module->slug] = $module;
                }
            }
            ksort($this->modules);
        }
        return $this->modules;
    }

    public function find(string $slug): ?Module
    {
        return $this->all()[$slug] ?? null;
    }

    public function isEnabled(string $slug): bool
    {
        return (bool) $this->find($slug)?->enabled;
    }

    /** @return Module[] the switched-on modules, each after the ones it needs */
    public function enabled(): array
    {
        $ordered = [];
        $visit = function (Module $module, array $trail = []) use (&$visit, &$ordered) {
            if (isset($ordered[$module->slug]) || in_array($module->slug, $trail, true)) {
                return;
            }
            foreach ($module->requires as $needed) {
                $other = $this->find($needed);
                if (! $other?->enabled) {
                    return;   // something it needs is missing or off: it stays out
                }
                $visit($other, [...$trail, $module->slug]);
            }
            $ordered[$module->slug] = $module;
        };
        foreach ($this->all() as $module) {
            if ($module->enabled) {
                $visit($module);
            }
        }
        return array_values($ordered);
    }

    /** Called once while the application starts. */
    public function boot(): void
    {
        spl_autoload_register(function (string $class) {
            if (! str_starts_with($class, 'Modules\\')) {
                return;
            }
            foreach ($this->all() as $module) {
                if ($module->enabled && str_starts_with($class, $module->namespace.'\\')) {
                    $file = $module->path('src/'.str_replace('\\', '/', substr($class, strlen($module->namespace) + 1)).'.php');
                    if (is_file($file)) {
                        require_once $file;
                    }
                    return;
                }
            }
        });

        foreach ($this->enabled() as $module) {
            $this->start($module);
        }
    }

    private function start(Module $module): void
    {
        if (isset($this->started[$module->slug]) || ! $module->provider || ! class_exists($module->provider)) {
            return;
        }
        $provider = new ($module->provider)($this->app);
        if ($provider instanceof ModuleServiceProvider) {
            $provider->module = $module;
        }
        $this->app->register($provider);
        $this->started[$module->slug] = true;
    }

    /** Switches a module on (with what it needs already on), and creates its tables. */
    public function enable(string $slug, bool $migrate = true): void
    {
        $module = $this->find($slug) ?? throw new RuntimeException(__('There is no module ":slug".', ['slug' => $slug]));
        foreach ($module->requires as $needed) {
            if (! $this->isEnabled($needed)) {
                throw new RuntimeException(__(':module needs the module ":needed": switch that on first.', ['module' => $module->name, 'needed' => $needed]));
            }
        }
        $this->save([...$this->enabledSlugs(), $slug]);
        $module = $this->find($slug);
        $this->start($module);
        if ($migrate && is_dir($module->path('database/migrations'))) {
            Artisan::call('migrate', ['--path' => $module->path('database/migrations'), '--realpath' => true, '--force' => true]);
        }
    }

    /** Switches a module off. Its tables and data stay, so switching it on again loses nothing. */
    public function disable(string $slug): void
    {
        foreach ($this->all() as $other) {
            if ($other->enabled && in_array($slug, $other->requires, true)) {
                throw new RuntimeException(__(':other needs this module: switch that off first.', ['other' => $other->name]));
            }
        }
        $this->save(array_diff($this->enabledSlugs(), [$slug]));
    }

    /** Adds (or replaces) a module from an uploaded zip. It is not switched on by this. */
    public function installZip(string $zipPath): Module
    {
        $data = PackageZip::install($zipPath, $this->root(), 'module.json');
        $this->modules = null;
        return $this->find($data['slug']) ?? throw new RuntimeException(__('The module.json in the archive is not valid.'));
    }
}
