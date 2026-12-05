<?php

namespace Tests\Feature;

use App\Modules\ModuleManager;
use App\Support\Settings;
use App\Themes\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeAndModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->installed();
    }

    public function test_a_themes_files_are_served_and_nothing_else(): void
    {
        $this->get('/theme/argus/argus.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8');
        $this->get('/theme/argus/fonts/cinzel-latin.woff2')->assertOk();
        $this->get('/theme/argus/../theme.json')->assertNotFound();
        $this->get('/theme/argus/%2e%2e/theme.json')->assertNotFound();
        $this->get('/theme/argus/missing.css')->assertNotFound();
        $this->get('/theme/nope/argus.css')->assertNotFound();
    }

    public function test_a_child_theme_adds_its_stylesheet_after_its_parents(): void
    {
        if (! is_dir(base_path('themes/ember'))) {
            $this->markTestSkipped('The example child theme "ember" is not in this copy.');
        }
        $themes = app(ThemeManager::class);
        $this->assertCount(1, $themes->styles());

        $themes->activate('ember');
        Settings::forget();
        $styles = $themes->styles();
        $this->assertCount(2, $styles);
        $this->assertStringContainsString('/theme/argus/argus.css', $styles[0]);
        $this->assertStringContainsString('/theme/ember/ember.css', $styles[1]);
        $this->get('/')->assertOk()->assertSee('/theme/ember/ember.css', false);
        // a file only the parent has is found there
        $this->assertStringContainsString('/theme/argus/favicon.svg', $themes->asset('favicon.svg'));
    }

    public function test_theme_options_become_css_variables_and_bad_values_are_dropped(): void
    {
        Settings::set('theme.options', ['argus' => ['accent' => '#ff0000', 'ground' => 'red;} body{display:none']]);
        $css = app(ThemeManager::class)->optionCss();
        $this->assertSame(':root{--opt-accent: #ff0000;}', $css);
    }

    public function test_every_bundled_module_is_found_and_off(): void
    {
        $modules = app(ModuleManager::class);
        foreach ($modules->all() as $module) {
            $this->assertFalse($module->enabled, $module->slug);
            $this->assertNotNull($module->provider, $module->slug);
        }
        $this->assertSame([], $modules->enabled());
    }
}
