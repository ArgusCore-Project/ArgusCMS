<?php

namespace App\Filament\Pages;

use App\Support\Seo;
use App\Support\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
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
use Illuminate\Support\Facades\Cache;
use UnitEnum;

/** How search engines and link previews see the site, and what keeps programs from creating accounts. Owner only. */
class SearchAndBots extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Search engines and bots';

    protected static ?string $title = 'Search engines and bots';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function mount(): void
    {
        if ($problem = \App\Support\SiteUrl::proxyProblem()) {
            Notification::make()->title('Every visitor looks like one address')->body($problem)->danger()->persistent()->send();
        }
        $this->form->fill([
            'seo' => [
                'index' => (bool) Settings::get('seo.index'), 'index_armory' => (bool) Settings::get('seo.index_armory'),
                'ai_crawlers' => (bool) Settings::get('seo.ai_crawlers'), 'description' => Settings::get('seo.description'),
                'image' => filled(Settings::get('seo.image')) && ! preg_match('#^https?://#i', Settings::get('seo.image')) ? Settings::get('seo.image') : null, 'google' => Settings::get('seo.google'), 'bing' => Settings::get('seo.bing'),
            ],
            'bots' => ['accounts_per_day' => (int) Settings::get('bots.accounts_per_day'), 'confirm_email' => (bool) Settings::get('site.confirm_email')],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Search engines')->description('The site tells them what each page is, lists its pages at /sitemap.xml and its rules at /robots.txt. Sign-in, account and admin pages are never shown.')->columns(2)->schema([
                Toggle::make('seo.index')->label('Search engines may show this site')->helperText('Off: every page asks not to be listed, and robots.txt closes the site. For a site that is not open yet.'),
                Toggle::make('seo.index_armory')->label('... and the armory\'s character pages')->helperText('Off: character and guild pages stay out of search results, so players\' names are not found there.'),
                Toggle::make('seo.ai_crawlers')->label('Allow crawlers that collect text for AI models')->helperText('Off: robots.txt asks '.count(Seo::AI_CRAWLERS).' known ones (GPTBot, ClaudeBot, Google-Extended, CCBot...) to stay out. It is a request: the well-known ones keep to it, others may not.'),
                Textarea::make('seo.description')->label('What the site is, in one or two sentences')->rows(2)->maxLength(300)->columnSpanFull()
                    ->helperText('Shown under the site\'s name in search results and link previews, on pages that have no text of their own. Empty: the line under the name.'),
            ]),
            Section::make('Link previews')->description('What Discord and social media show when someone posts a link to the site. A news post shows its own picture.')->schema([
                FileUpload::make('seo.image')->label('Picture')->image()->disk('public')->directory('seo')->maxSize(4096)
                    ->helperText('1200 x 630 pixels works everywhere; put the site\'s name in it, since a preview shows the picture large. None: the picture the theme brings, if it has one.'),
            ]),
            Section::make('Proof of ownership')->description('The codes Google Search Console and Bing Webmaster Tools give you to show the site is yours (the "HTML tag" method: only the code, not the whole tag).')->columns(2)->schema([
                TextInput::make('seo.google')->label('Google')->maxLength(120)->regex('/^[A-Za-z0-9_\-]*$/'),
                TextInput::make('seo.bing')->label('Bing')->maxLength(120)->regex('/^[A-Za-z0-9_\-]*$/'),
            ]),
            Section::make('New accounts')->description('Each new account is also a game account. The form already refuses programs (a field people never see, and a form sent within three seconds) and takes eight tries a minute per address.')->columns(2)->schema([
                TextInput::make('bots.accounts_per_day')->label('New accounts per address a day')->numeric()->minValue(0)->maxValue(1000)->required()
                    ->helperText('0: no limit. A household or a LAN party shares one address.'),
                Toggle::make('bots.confirm_email')->label('The e-mail address must be confirmed first')
                    ->helperText('The account is made when the player opens the link they are sent. Needs the e-mail server under Site -> Settings.'),
            ]),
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
        $data = $this->form->getState();
        $confirm = (bool) ($data['bots']['confirm_email'] ?? false);
        $noMail = $confirm && blank(((array) Settings::get('mail', []))['host'] ?? null);

        Settings::set([
            'seo.index' => (bool) $data['seo']['index'], 'seo.index_armory' => (bool) $data['seo']['index_armory'],
            'seo.ai_crawlers' => (bool) $data['seo']['ai_crawlers'], 'seo.description' => (string) ($data['seo']['description'] ?? ''),
            'seo.image' => (string) ($data['seo']['image'] ?? ''), 'seo.google' => (string) ($data['seo']['google'] ?? ''), 'seo.bing' => (string) ($data['seo']['bing'] ?? ''),
            'bots.accounts_per_day' => (int) $data['bots']['accounts_per_day'],
            'site.confirm_email' => $confirm && ! $noMail,
        ]);
        Settings::forget();
        Cache::forget('seo.sitemap');

        if ($noMail) {
            $this->data['bots']['confirm_email'] = false;
            Notification::make()->title('Saved, without the e-mail confirmation')->body('No e-mail server is set under Site -> Settings, so no link could be sent and nobody could create an account.')->warning()->persistent()->send();
            return;
        }
        Notification::make()->title('Saved')->success()->send();
    }
}
