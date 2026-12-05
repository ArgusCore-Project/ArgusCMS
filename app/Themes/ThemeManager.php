<?php

namespace App\Themes;

use App\Modules\ModuleManager;
use App\Support\PackageZip;
use App\Support\Settings;
use Illuminate\Support\Facades\View;
use RuntimeException;

/**
 * Themes are folders in themes/, each with a theme.json. A theme can hold:
 *   views/                       any of the site's views, under the same name (layouts/site.blade.php, home.blade.php...)
 *   views/modules/<slug>/        a module's views
 *   assets/                      stylesheets, scripts, pictures, fonts (served at /theme/<slug>/...)
 * and name a "parent": whatever it does not hold itself comes from the parent, then from the site's own views. So
 * a theme may be one stylesheet that changes a few colours, or a whole new site.
 */
class ThemeManager
{
    public const DEFAULT = 'argus';

    /** @var array<string, Theme>|null */
    private ?array $themes = null;

    public function root(): string
    {
        return base_path('themes');
    }

    /** @return array<string, Theme> */
    public function all(): array
    {
        if ($this->themes === null) {
            $this->themes = [];
            foreach (glob($this->root().'/*', GLOB_ONLYDIR) ?: [] as $dir) {
                if ($theme = Theme::read($dir)) {
                    $this->themes[$theme->slug] = $theme;
                }
            }
            ksort($this->themes);
        }
        return $this->themes;
    }

    public function find(string $slug): ?Theme
    {
        return $this->all()[$slug] ?? null;
    }

    public function active(): ?Theme
    {
        return $this->find((string) Settings::get('site.theme')) ?? $this->find(self::DEFAULT);
    }

    /** @return Theme[] the active theme, then its parent, then that one's parent */
    public function chain(): array
    {
        $chain = [];
        $theme = $this->active();
        while ($theme && ! isset($chain[$theme->slug])) {
            $chain[$theme->slug] = $theme;
            $theme = $theme->parent ? $this->find($theme->parent) : null;
        }
        return array_values($chain);
    }

    /** Puts the themes' view folders in front of the site's own. Called once all modules have started. */
    public function boot(ModuleManager $modules): void
    {
        foreach (array_reverse($this->chain()) as $theme) {
            if (is_dir($theme->path('views'))) {
                View::getFinder()->prependLocation($theme->path('views'));
            }
            foreach ($modules->enabled() as $module) {
                if (is_dir($dir = $theme->path('views/modules/'.$module->slug))) {
                    View::prependNamespace($module->slug, $dir);
                }
            }
        }
    }

    public function activate(string $slug): void
    {
        $this->find($slug) ?? throw new RuntimeException(__('There is no theme ":slug".', ['slug' => $slug]));
        Settings::set('site.theme', $slug);
    }

    /** @return string[] addresses of the stylesheets: the parent's first, the active theme's last */
    public function styles(): array
    {
        return $this->assets('styles');
    }

    /** @return string[] */
    public function scripts(): array
    {
        return $this->assets('scripts');
    }

    private function assets(string $kind): array
    {
        $urls = [];
        foreach (array_reverse($this->chain()) as $theme) {
            foreach ($theme->$kind as $file) {
                $urls[] = $this->asset($file, $theme);
            }
        }
        return $urls;
    }

    /** The address of a file in a theme's assets/ folder: the active theme's, else the first parent that has it. */
    public function asset(string $file, ?Theme $theme = null): string
    {
        if ($theme === null) {
            foreach ($this->chain() as $candidate) {
                if (is_file($candidate->path('assets/'.$file))) {
                    $theme = $candidate;
                    break;
                }
            }
            $theme ??= $this->active();
        }
        $stamp = @filemtime($theme?->path('assets/'.$file) ?? '') ?: 0;
        return url('theme/'.($theme?->slug ?? self::DEFAULT).'/'.ltrim($file, '/')).'?v='.$stamp;
    }

    /** The owner's values for the active theme's options, as CSS custom properties (--opt-<key>). */
    public function optionCss(): string
    {
        $css = '';
        $saved = (array) Settings::get('theme.options', []);
        foreach ($this->chain() as $theme) {
            foreach ($theme->options as $key => $option) {
                $value = (string) ($saved[$theme->slug][$key] ?? '');
                $ok = $option['type'] === 'color' ? preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) : preg_match('/^[\w\s.,%#()-]{1,80}$/u', $value);
                if ($value !== '' && $ok) {
                    $css .= "--opt-$key: $value;";
                }
            }
        }
        return $css === '' ? '' : ":root{{$css}}";
    }

    public function installZip(string $zipPath): Theme
    {
        $data = PackageZip::install($zipPath, $this->root(), 'theme.json');
        $this->themes = null;
        return $this->find($data['slug']) ?? throw new RuntimeException(__('The theme.json in the archive is not valid.'));
    }
}
