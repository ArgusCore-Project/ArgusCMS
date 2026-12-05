<?php

namespace App\Providers;

use App\Game\GameManager;
use App\Models\Page;
use App\Modules\ModuleManager;
use App\Support\EnvFile;
use App\Support\Install;
use App\Support\Menu;
use App\Themes\ThemeManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->ensureKey();

        if (filled($proxies = config('argus.trusted_proxies'))) {
            \Illuminate\Http\Middleware\TrustProxies::at($proxies === '*' ? '*' : \App\Support\SiteUrl::proxies((string) $proxies));
        }

        $this->app->singleton(GameManager::class);
        $this->app->singleton(ThemeManager::class);
        $this->app->singleton(ModuleManager::class, fn ($app) => new ModuleManager($app));

        // Menus and hooks are filled anew by each start of the application
        Menu::reset();
        \App\Support\Hooks::reset();
        \App\Support\Seo::reset();

        // Modules start here, as early as packages do, so the admin panel and the router see them
        $this->app->make(ModuleManager::class)->boot();
    }

    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::defaultView('partials.pagination');

        Blade::directive('hook', fn (string $expression) => "<?php echo \\App\\Support\\Hooks::render($expression); ?>");

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Routing\Events\RouteMatched::class, fn () => \App\Support\Seo::newPage());

        // The link in a "forgot password" mail goes to the site's known address, never to the one a request claims
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(fn ($user, string $token) => \App\Support\SiteUrl::to(
            route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false)
        ));

        RateLimiter::for('reading', fn (Request $request) => [Limit::perMinute(120)->by($request->ip())]);
        RateLimiter::for('sign-in', fn (Request $request) => [Limit::perMinute(8)->by($request->ip())]);
        RateLimiter::for('writing', fn (Request $request) => [Limit::perMinute(6)->by($request->user()?->id ?: $request->ip())]);

        Menu::add('main', 'Home', '/', 10);
        Menu::add('main', 'News', 'news.index', 20);
        Menu::add('account', 'Overview', 'account', 10, 'players');
        Menu::add('account', 'Password', 'account.password', 90, 'players');

        // Once every module has started: the owner's pages in the menu, and the theme's views in front of everything
        $this->app->booted(function () {
            if (Install::done()) {
                try {
                    foreach (Page::where('published', true)->where('in_menu', true)->orderBy('sort')->get(['slug', 'title']) as $page) {
                        Menu::add('main', $page->title, '/page/'.$page->slug, 60);
                    }
                } catch (Throwable) {
                    // the database is away: the site still answers, without those entries
                }
            }
            $this->useMailSettings();
            $this->app->make(ThemeManager::class)->boot($this->app->make(ModuleManager::class));
        });
    }

    /** The owner's e-mail server from Settings, in place of the one in .env (forgotten passwords are sent with it). */
    private function useMailSettings(): void
    {
        $mail = (array) \App\Support\Settings::get('mail', []);
        if (blank($mail['host'] ?? null)) {
            return;
        }
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $mail['host'],
            'mail.mailers.smtp.port' => (int) ($mail['port'] ?? 587),
            'mail.mailers.smtp.username' => $mail['username'] ?? null,
            'mail.mailers.smtp.password' => \App\Support\Settings::secret('mail.password'),
            'mail.from.address' => $mail['from'] ?? config('mail.from.address'),
            'mail.from.name' => \App\Support\Settings::get('site.name'),
        ]);
    }

    /** A new copy has no .env and no key: both are made on the first request, so the owner starts in the browser. */
    private function ensureKey(): void
    {
        if (config('app.key') || $this->app->runningUnitTests()) {
            return;
        }
        $key = 'base64:'.base64_encode(random_bytes(32));
        try {
            EnvFile::set(['APP_KEY' => $key]);
        } catch (Throwable) {
            // not writable: the key lasts for this request; the setup wizard says what to fix
        }
        config(['app.key' => $key]);
    }
}
