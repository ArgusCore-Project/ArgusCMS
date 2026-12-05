<?php

namespace App\Http\Controllers;

use App\Game\GameManager;
use App\Models\Page;
use App\Models\Post;
use App\Models\Realm;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\EnvFile;
use App\Support\Install;
use App\Support\Settings;
use App\Themes\ThemeManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

/**
 * The setup wizard: what the server needs, the site's own database, the game server's databases, the owner's
 * account, and which modules and theme to start with. Nothing is created before the last step, except the
 * database settings in .env (they are tried first).
 */
class InstallController extends Controller
{
    private const STEPS = ['welcome', 'database', 'game', 'owner', 'modules'];

    public function __construct(private GameManager $game, private ModuleManager $modules, private ThemeManager $themeManager) {}

    public function show(Request $request)
    {
        $step = $request->session()->get('install.step', 'welcome');
        $step = in_array($step, self::STEPS, true) && $request->session()->get('install.unlocked') ? $step : 'welcome';
        Install::code();   // made now, so it is there to be read

        return view('install.'.$step, [
            'step'    => $step,
            'steps'   => self::STEPS,
            'checks'  => $this->checks(),
            'saved'   => (array) $request->session()->get('install.data', []),
            'modules' => $this->modules->all(),
            'themeList' => $this->themeManager->all(),
            'drivers' => $this->game->available(),
        ]);
    }

    public function back(Request $request, string $step)
    {
        $current = array_search($request->session()->get('install.step', 'welcome'), self::STEPS, true);
        $wanted = array_search($step, self::STEPS, true);
        if ($wanted !== false && $wanted < (int) $current) {
            $request->session()->put('install.step', $step);
        }
        return redirect()->route('install');
    }

    public function save(Request $request, string $step)
    {
        abort_unless($step === $request->session()->get('install.step', 'welcome') && in_array($step, self::STEPS, true), 404);
        // Nothing after the first page without the setup code
        abort_unless($step === 'welcome' || $request->session()->get('install.unlocked'), 404);
        return $this->{'save'.ucfirst($step)}($request);
    }

    private function next(Request $request, string $step, array $data = [])
    {
        $request->session()->put('install.data', $data + (array) $request->session()->get('install.data', []));
        $request->session()->put('install.step', $step);
        return redirect()->route('install');
    }

    /** What the server must have: [['label' =>, 'ok' =>, 'hint' =>], ...] */
    private function checks(): array
    {
        $writable = fn (string $path) => is_writable($path);
        $env = is_file(EnvFile::path()) ? $writable(EnvFile::path()) : $writable(base_path());
        return [
            ['label' => 'PHP 8.2 or newer', 'ok' => PHP_VERSION_ID >= 80200, 'hint' => 'This server runs PHP '.PHP_VERSION.'.'],
            ['label' => 'A database extension (pdo_mysql)', 'ok' => extension_loaded('pdo_mysql'), 'hint' => 'Install PHP\'s pdo_mysql extension: the game server\'s databases are MySQL or MariaDB.'],
            ['label' => 'Big-number maths (gmp or bcmath)', 'ok' => extension_loaded('gmp') || extension_loaded('bcmath'), 'hint' => 'Install PHP\'s gmp (faster) or bcmath extension: game passwords are computed with it.'],
            ['label' => 'mbstring, openssl and zip', 'ok' => extension_loaded('mbstring') && extension_loaded('openssl') && extension_loaded('zip'), 'hint' => 'Install the PHP extensions mbstring, openssl and zip.'],
            ['label' => 'The folders storage/ and bootstrap/cache/ can be written', 'ok' => $writable(storage_path()) && $writable(storage_path('app')) && $writable(storage_path('framework/sessions')) && $writable(base_path('bootstrap/cache')), 'hint' => 'Give the web server\'s user write access to storage/ and bootstrap/cache/.'],
            ['label' => 'The settings file .env can be written', 'ok' => $env, 'hint' => 'Give the web server\'s user write access to the file .env in the site\'s folder (or to the folder, so it can be made).'],
            ['label' => 'The folders modules/ and themes/ can be written', 'ok' => $writable(base_path('modules')) && $writable(base_path('themes')), 'hint' => 'Without write access, modules and themes cannot be uploaded in the admin; copying their folders by hand still works.', 'optional' => true],
        ];
    }

    private function saveWelcome(Request $request)
    {
        $tries = 'setup-code:'.$request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($tries, 10)) {
            return back()->withErrors(['code' => __('Too many wrong codes. Wait a few minutes and try again.')]);
        }
        if (! hash_equals(Install::code(), strtoupper(trim((string) $request->input('code'))))) {
            \Illuminate\Support\Facades\RateLimiter::hit($tries, 600);
            return back()->withErrors(['code' => __('That is not the setup code. It is in the file storage/app/setup-code.txt in the site\'s folder on the server.')]);
        }
        $request->session()->put('install.unlocked', true);

        foreach ($this->checks() as $check) {
            if (! $check['ok'] && empty($check['optional'])) {
                return back()->withErrors(['checks' => __('Something the site needs is still missing. Fix the lines marked below, then try again.')]);
            }
        }
        return $this->next($request, 'database');
    }

    private function saveDatabase(Request $request)
    {
        $data = $request->validate([
            'driver'   => ['required', 'in:mysql,sqlite'],
            'host'     => ['required_if:driver,mysql', 'nullable', 'string', 'max:255'],
            'port'     => ['nullable', 'integer', 'between:1,65535'],
            'database' => ['required_if:driver,mysql', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_$-]+$/'],
            'username' => ['required_if:driver,mysql', 'nullable', 'string', 'max:64'],
            'password' => ['nullable', 'string', 'max:255'],
        ]);

        if ($data['driver'] === 'sqlite') {
            if (! extension_loaded('pdo_sqlite')) {
                return back()->withInput()->withErrors(['driver' => __('This server\'s PHP has no SQLite (pdo_sqlite).')]);
            }
            $file = database_path('database.sqlite');
            if (! is_file($file) && @file_put_contents($file, '') === false) {
                return back()->withInput()->withErrors(['driver' => __('The file database/database.sqlite cannot be made: give the web server\'s user write access to the folder database/.')]);
            }
            $env = ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $file];
            $connection = ['driver' => 'sqlite', 'database' => $file, 'prefix' => '', 'foreign_key_constraints' => true];
        } else {
            $env = [
                'DB_CONNECTION' => 'mysql', 'DB_HOST' => $data['host'], 'DB_PORT' => (string) ($data['port'] ?? 3306),
                'DB_DATABASE' => $data['database'], 'DB_USERNAME' => $data['username'], 'DB_PASSWORD' => (string) ($data['password'] ?? ''),
            ];
            $connection = [
                'driver' => 'mysql', 'host' => $env['DB_HOST'], 'port' => (int) $env['DB_PORT'], 'database' => $env['DB_DATABASE'],
                'username' => $env['DB_USERNAME'], 'password' => $env['DB_PASSWORD'], 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
            ];
        }

        try {
            config(['database.connections.install_try' => $connection]);
            DB::purge('install_try');
            $db = DB::connection('install_try');
            $db->getPdo();
            if ($db->getSchemaBuilder()->hasTable('users') || $db->getSchemaBuilder()->hasTable('settings')) {
                return back()->withInput()->withErrors(['database' => __('This database already holds a website\'s tables. Use an empty database for ArgusCMS (not the game server\'s).')]);
            }
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['database' => __('The database does not answer: :reason', ['reason' => $e->getMessage()])]);
        }

        EnvFile::set($env + ['APP_URL' => $request->getSchemeAndHttpHost()]);

        return $this->next($request, 'game', ['database' => ['driver' => $data['driver'], 'host' => $data['host'] ?? '', 'port' => $data['port'] ?? 3306, 'database' => $data['database'] ?? '', 'username' => $data['username'] ?? '']]);
    }

    private function saveGame(Request $request)
    {
        if ($request->boolean('skip')) {
            return $this->next($request, 'owner', ['game' => null]);
        }
        $data = $request->validate([
            'driver'     => ['required', 'string', 'in:'.implode(',', array_keys($this->game->available()))],
            'host'       => ['required', 'string', 'max:255'],
            'port'       => ['nullable', 'integer', 'between:1,65535'],
            'username'   => ['required', 'string', 'max:64'],
            'password'   => ['nullable', 'string', 'max:255'],
            'auth'       => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_$-]+$/'],
            'characters' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_$-]+$/'],
        ]);
        $data['port'] = (int) ($data['port'] ?? 3306);
        $data['password'] = (string) ($data['password'] ?? '');

        $this->previewGame($data);
        $driver = $this->game->driver($data['driver']);
        if ($problems = $driver->checkLogin()) {
            return back()->withInput($request->except('password'))->withErrors(['auth' => implode(' ', $problems)]);
        }
        if ($problems = $driver->checkCharacters($this->realmFor($data, ['name' => 'check']))) {
            return back()->withInput($request->except('password'))->withErrors(['characters' => implode(' ', $problems)]);
        }

        $data['password'] = Crypt::encryptString($data['password']);
        return $this->next($request, 'owner', ['game' => $data]);
    }

    /** Makes the typed game database the one the driver uses, for this request. */
    private function previewGame(array $game): void
    {
        Settings::preview([
            'game.driver' => $game['driver'],
            'game.auth' => ['host' => $game['host'], 'port' => $game['port'], 'database' => $game['auth'], 'username' => $game['username']],
            'game.auth_password' => Crypt::encryptString($game['password']),
        ]);
    }

    private function realmFor(array $game, array $values): Realm
    {
        return new Realm($values + [
            'driver' => $game['driver'],
            'characters' => ['host' => $game['host'], 'port' => $game['port'], 'database' => $game['characters'], 'username' => $game['username']],
            'characters_password' => $game['password'],
        ]);
    }

    private function saveOwner(Request $request)
    {
        $data = $request->validate([
            'site'     => ['required', 'string', 'max:60'],
            'name'     => ['required', 'string', 'min:3', 'max:24', 'regex:/^[A-Za-z0-9_]+$/'],
            'email'    => ['required', 'email:rfc', 'max:255'],
            'password' => \App\Support\PasswordPolicy::rules(128),
        ], ['name.regex' => __('The name may have letters, digits and the underscore only.')]);

        // With a game server connected: an existing game account under this address must be the owner's own
        $game = $request->session()->get('install.data.game');
        if ($game) {
            try {
                $this->previewGame(['password' => Crypt::decryptString($game['password'])] + $game);
                $accounts = $this->game->driver($game['driver'])->accounts();
                if ($accounts->find($data['email']) && ! $accounts->verify($data['email'], $data['password'])) {
                    return back()->withInput($request->except('password', 'password_confirmation'))
                        ->withErrors(['password' => __('A game account with this e-mail address exists already: enter that account\'s password, so the website uses the same one.')]);
                }
            } catch (Throwable $e) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['email' => __('The game server\'s database does not answer: :reason', ['reason' => $e->getMessage()])]);
            }
        }

        $data['password'] = Crypt::encryptString($data['password']);
        unset($data['password_confirmation']);
        return $this->next($request, 'modules', ['owner' => $data]);
    }

    private function saveModules(Request $request)
    {
        $data = $request->validate(['modules' => ['nullable', 'array'], 'modules.*' => ['string'], 'theme' => ['required', 'string']]);
        $saved = (array) $request->session()->get('install.data', []);
        $owner = $saved['owner'] ?? null;
        abort_unless($owner, 404);

        try {
            Artisan::call('migrate', ['--force' => true]);
            if (! file_exists(public_path('storage'))) {
                rescue(fn () => Artisan::call('storage:link'), report: false);   // pictures of news posts
            }

            Settings::tableReady();

            $game = $saved['game'] ?? null;
            Settings::set(['site.name' => $owner['site'], 'site.theme' => $this->themeManager->find($data['theme']) ? $data['theme'] : ThemeManager::DEFAULT]);
            $gameAccountId = null;
            if ($game) {
                $password = Crypt::decryptString($game['password']);
                Settings::set([
                    'game.driver' => $game['driver'],
                    'game.auth' => ['host' => $game['host'], 'port' => $game['port'], 'database' => $game['auth'], 'username' => $game['username']],
                ]);
                Settings::setSecret('game.auth_password', $password);
                Settings::forget();

                $driver = $this->game->driver($game['driver']);
                if (Realm::count() === 0) {
                    $realms = $driver->realmList() ?: [['id' => 1, 'name' => $owner['site'], 'address' => '127.0.0.1', 'port' => 8085]];
                    foreach ($realms as $n => $row) {
                        $this->realmFor(['password' => $password] + $game, ['name' => $row['name'], 'game_id' => $row['id'], 'address' => $row['address'], 'port' => $row['port'], 'sort' => $n])->save();
                    }
                    Settings::set('site.realmlist', $realms[0]['address']);
                }

                $ownerPassword = Crypt::decryptString($owner['password']);
                $accounts = $driver->accounts();
                $gameAccountId = ($accounts->find($owner['email']) ?? $accounts->create($owner['email'], $ownerPassword))->id;
            }

            $user = User::updateOrCreate(['email' => strtolower($owner['email'])], [
                'name' => $owner['name'], 'password' => Crypt::decryptString($owner['password']), 'rank' => User::OWNER, 'game_account_id' => $gameAccountId,
            ]);

            // Chosen modules, each after the ones it needs
            $wanted = array_values(array_intersect((array) ($data['modules'] ?? []), array_keys($this->modules->all())));
            for ($round = 0; $wanted && $round < 10; $round++) {
                foreach ($wanted as $i => $slug) {
                    $needs = $this->modules->find($slug)->requires;
                    if (! array_diff($needs, array_keys(array_filter($this->modules->all(), fn ($m) => $m->enabled)))) {
                        $this->modules->enable($slug);
                        unset($wanted[$i]);
                    }
                }
            }

            $this->firstContent($user);
            Install::finish();
        } catch (Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['finish' => __('The setup stopped: :reason', ['reason' => $e->getMessage()])]);
        }

        $request->session()->forget('install');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/')->with('status', __('ArgusCMS is set up. The admin panel is in the menu under your name.'));
    }

    /** A first news post and the "How to connect" page, so the new site is not empty. */
    private function firstContent(User $owner): void
    {
        if (Post::count() === 0) {
            Post::create([
                'title' => 'Welcome to '.Settings::get('site.name'),
                'body' => "The website is up. Create your account here and sign in to the game with the same e-mail address and password.\n\nThis post is yours to change or delete in the admin panel, under **News**.",
                'author_id' => $owner->id, 'published_at' => now(),
            ]);
        }
        if (Page::count() === 0) {
            Page::create([
                'slug' => 'connect', 'title' => 'How to connect', 'in_menu' => true,
                'body' => "## 1. Create an account\n\nRegister on this website. The e-mail address and password are your game login too.\n\n## 2. Get the game\n\nYou need a World of Warcraft: Legion client, version **7.3.5 (26972)**.\n\n## 3. Point the client at {site}\n\nOpen `WTF/Config.wtf` in the game's folder and set:\n\n```\nSET portal \"{realmlist}\"\n```\n\n## 4. Play\n\nStart the game with the 64-bit launcher your server team provides and sign in with your e-mail address.",
            ]);
        }
    }
}
