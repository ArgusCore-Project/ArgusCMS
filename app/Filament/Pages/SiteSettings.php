<?php

namespace App\Filament\Pages;

use App\Game\GameManager;
use App\Http\Middleware\SetLocale;
use App\Support\Settings;
use App\Support\SiteUrl;
use App\Themes\ThemeManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** The site's settings, the game server's login database and the active theme's options. Owner only. */
class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function mount(): void
    {
        $this->form->fill([
            'site' => [
                'url' => Settings::get('site.url'),
                'name' => Settings::get('site.name'), 'tagline' => Settings::get('site.tagline'), 'realmlist' => Settings::get('site.realmlist'),
                'discord' => Settings::get('site.discord'), 'locale' => Settings::get('site.locale'),
                'registration' => (bool) Settings::get('site.registration'), 'comments' => (bool) Settings::get('site.comments'),
            ],
            'game' => ['driver' => Settings::get('game.driver')] + (array) Settings::get('game.auth', []),
            'mail' => (array) Settings::get('mail', []),
            'theme' => (array) Settings::get('theme.options', []),
        ]);

        // Two things only the owner can put right, said where they are set
        if (! SiteUrl::isPrimary() && ! SiteUrl::saved()) {
            Notification::make()->title('You are on '.request()->getHttpHost().', but the site\'s e-mails link to '.SiteUrl::known())
                ->body('Links in "forgot password" and confirmation mails go to the address below under "The site\'s address" (or, while that is empty, the one the site was set up under). If visitors use the address you are on now, enter it there.')
                ->warning()->persistent()->send();
        }
        if ($problem = SiteUrl::proxyProblem()) {
            Notification::make()->title('Every visitor looks like one address')->body($problem)->danger()->persistent()->send();
        }
    }

    public function form(Schema $schema): Schema
    {
        $themeFields = [];
        foreach (app(ThemeManager::class)->chain() as $theme) {
            foreach ($theme->options as $key => $option) {
                $field = $option['type'] === 'color' ? ColorPicker::make("theme.{$theme->slug}.$key") : TextInput::make("theme.{$theme->slug}.$key")->maxLength(80);
                $themeFields[] = $field->label($option['label'])->placeholder($option['default'])->helperText('Empty: the theme\'s own ('.$option['default'].').');
            }
        }

        return $schema->statePath('data')->components([
            Section::make('Website')->columns(2)->schema([
                TextInput::make('site.name')->label('Name')->required()->maxLength(60),
                TextInput::make('site.url')->label('The site\'s address')->maxLength(255)->placeholder(request()->getSchemeAndHttpHost())
                    ->helperText('As visitors type it, e.g. https://play.example. Every link the site writes then uses it: in e-mails, for search engines and in link previews, whatever address a request claims. Save it while you are on that address (or on the one the site was set up under). Empty: the address the site was set up under ('.(config('app.url') ?: 'none').').'),
                TextInput::make('site.tagline')->label('Line under the name')->maxLength(160),
                TextInput::make('site.realmlist')->label('Portal address')->maxLength(255)->helperText('What players put in Config.wtf; shown with the realms and in pages as {realmlist}.'),
                TextInput::make('site.discord')->label('Discord invitation')->url()->maxLength(255),
                Select::make('site.locale')->label('Language')->options(SetLocale::available())->native(false)->required(),
                Toggle::make('site.registration')->label('New accounts can be created'),
                Toggle::make('site.comments')->label('Comments under news'),
            ]),
            Section::make('Game server: login database')->description('Where game accounts are created and checked. Each realm\'s characters database is set under Game -> Realms.')->columns(2)->schema([
                Select::make('game.driver')->label('Server software')->options(fn () => app(GameManager::class)->available())->native(false)->required(),
                TextInput::make('game.host')->label('Server')->maxLength(255),
                TextInput::make('game.port')->label('Port')->numeric(),
                TextInput::make('game.database')->label('Database')->maxLength(64),
                TextInput::make('game.username')->label('User')->maxLength(64),
                TextInput::make('game.password')->label('Password')->password()->revealable()->helperText('Empty: stays as it is.'),
            ]),
            Section::make('E-mail')->description('The server the site sends mail with: the link for a forgotten password. Without it nothing is sent.')->columns(2)->schema([
                TextInput::make('mail.host')->label('SMTP server')->maxLength(255),
                TextInput::make('mail.port')->label('Port')->numeric()->placeholder('587'),
                TextInput::make('mail.username')->label('User')->maxLength(255),
                TextInput::make('mail.password')->label('Password')->password()->revealable()->helperText('Empty: stays as it is.'),
                TextInput::make('mail.from')->label('Sender address')->email()->maxLength(255),
            ]),
            Section::make('Theme options')->description('Values of the active theme. Themes are chosen under Site -> Themes.')->columns(2)->schema($themeFields)->visible((bool) $themeFields),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        $site = $data['site'];

        // The site's address: only the one this very request came in under, so a typing mistake cannot send every
        // link (the admin panel's too) somewhere the owner cannot follow
        $address = trim((string) ($site['url'] ?? ''));
        if ($address !== '') {
            $clean = SiteUrl::clean($address);
            $here = strtolower(request()->getHost());
            $setUpUnder = parse_url((string) SiteUrl::clean((string) config('app.url')), PHP_URL_HOST);
            if ($clean === null || (parse_url($clean, PHP_URL_HOST) !== $here && $here !== $setUpUnder)) {
                Notification::make()->title('The site\'s address was not saved')
                    ->body('Enter it as scheme and name only (https://play.example), and open this page under that address first: you are on '.request()->getHttpHost().'.')->danger()->persistent()->send();
                return;
            }
            $address = $clean;
        }
        if ($address !== (string) Settings::get('site.url')) {
            \App\Support\Audit::log('The site\'s address changed', ['to' => $address ?: '(empty)']);
            \Illuminate\Support\Facades\Cache::forget('seo.sitemap');
        }
        \App\Support\Audit::log('Settings saved');
        Settings::set([
            'site.url' => $address,
            'site.name' => $site['name'], 'site.tagline' => (string) $site['tagline'], 'site.realmlist' => (string) $site['realmlist'],
            'site.discord' => (string) $site['discord'], 'site.locale' => $site['locale'],
            'site.registration' => (bool) $site['registration'], 'site.comments' => (bool) $site['comments'],
            'game.driver' => $data['game']['driver'],
            'game.auth' => ['host' => (string) ($data['game']['host'] ?? ''), 'port' => (int) ($data['game']['port'] ?? 3306), 'database' => (string) ($data['game']['database'] ?? ''), 'username' => (string) ($data['game']['username'] ?? '')],
            'theme.options' => $data['theme'] ?? [],
            'mail' => ['host' => (string) ($data['mail']['host'] ?? ''), 'port' => (int) ($data['mail']['port'] ?? 587), 'username' => (string) ($data['mail']['username'] ?? ''), 'from' => (string) ($data['mail']['from'] ?? '')],
        ]);
        if (filled($data['mail']['password'] ?? null)) {
            Settings::setSecret('mail.password', $data['mail']['password']);
        }
        if (filled($data['game']['password'] ?? null)) {
            Settings::setSecret('game.auth_password', $data['game']['password']);
        }
        Settings::forget();

        $problems = filled($data['game']['host'] ?? null) ? app(GameManager::class)->driver()->checkLogin() : [];
        $problems
            ? Notification::make()->title('Saved, but the game\'s login database cannot be used')->body(implode(' ', $problems))->warning()->persistent()->send()
            : Notification::make()->title('Saved')->success()->send();
    }
}
