# Writing a module

A module is a folder in `modules/` with a `module.json`. Switched on, its classes are loaded from `src/`, and what is
in its folders is used without any registration:

```
modules/Guides/
  module.json
  src/Provider.php              the module's service provider
  src/Filament/Resources/       admin pages (also src/Filament/Pages/)
  routes/web.php                its pages
  resources/views/              its views, used as guides::name
  database/migrations/          its tables, made when it is switched on
  lang/de.json                  translations
  assets/                       files served at /module/<slug>/assets/...
```

```json
{
    "slug": "guides",
    "name": "Guides",
    "description": "Class guides written by the team.",
    "version": "1.0.0",
    "author": "You",
    "namespace": "Modules\\Guides",
    "provider": "Provider",
    "requires": []
}
```

`slug`: lower-case letters, digits, dashes. `namespace`: always `Modules\<Name>`. `requires`: slugs of modules that
must be on first.

```php
namespace Modules\Guides;

use App\Modules\ModuleServiceProvider;
use App\Support\Hooks;
use App\Support\Menu;
use App\Support\Settings;

class Provider extends ModuleServiceProvider
{
    protected function start(): void
    {
        Menu::add('main', 'Guides', 'guides.index', 35);            // top navigation
        Menu::add('account', 'My guides', 'guides.mine', 50, 'players');
        Hooks::add('home.side', 'guides::widgets.latest');          // a view, or a closure that returns one
        Settings::defaults(['guides.per_page' => 10]);
    }
}
```

Views extend `layouts.site` and use the theme's classes (`ag-wrap`, `ag-title`, `ag-panel`, `ag-table`, `ag-btn`,
`ag-form`, `ag-grid`...), so a module looks right in every theme.

## Places a module can add to (`@hook`)

| Place | Where | Data |
|---|---|---|
| `head` | inside `<head>` | |
| `body.end` | before `</body>` | |
| `footer.links` | the footer's links | |
| `home.top` | start page, under the hero | |
| `home.main` | start page, under the news | |
| `home.side` | start page, side column (appears when something is added) | |
| `news.after` | under a news post | `post` |
| `auth.login` | the sign-in page, under the form (another way to sign in) | |
| `auth.register` | the create-account page, under the form | |
| `account.overview` | the account page | `user`, `account` |
| `account.character` | next to each character on the account page | `character`, `realm` |
| `armory.character` | a character's armory page (Armory module) | `character`, `realm` |

Menus: `main`, `account`. `show`: `everyone`, `guests`, `players`, `staff`.

## Search engines and link previews

`App\Support\Seo` prints every page's tags (description, canonical address, robots, Open Graph for link previews,
structured data), writes `/robots.txt` and `/sitemap.xml`. A controller says what its page is before it returns the view:

```php
Seo::describe('Illidari, level 110 Night Elf Demon Hunter on Argus');   // or @section('description', ...) in the view
Seo::image($url);                    // the preview's picture; else the owner's, else the theme's assets/social.jpg
Seo::article($published, $changed);  // a post, a topic
Seo::schema(['@type' => 'Event', 'name' => ...]);   // schema.org data
Seo::noindex();                      // a page about one visitor, or one that is gone tomorrow
Seo::canonical(route('shop.index')); // one address for a list shown in several orders
```

and a module adds its pages when it starts:

```php
Seo::sitemap(fn () => [[route('events.index'), null], [route('events.show', $event), $event->updated_at]]);
Seo::disallow('/events/mine');       // a path search engines stay out of
```

A page with `?q=` (search results) and the sign-in, account and admin pages are never listed. The owner's switches are
in Admin -> Site -> Search engines and bots.

A form that anyone can send without signing in takes `@include('partials.bot-check')`, and its controller asks
`App\Support\BotCheck::problem($request)` first (a message, or null): a field only programs fill in, and a form sent
within three seconds.

## The game server

Never query the game's databases yourself: ask the driver, so the module works with every server software.

```php
$account = $request->user()->gameAccount();                  // App\Game\Data\GameAccount or null
$characters = $realm->characterStore()->ofAccount($account); // App\Game\Data\Character[]
$console = app(\App\Game\GameManager::class)->driver($realm->driver)->console($realm);   // null when not set up
$console?->run('send items Name "Subject" "Text" 12345:1');
```

Game calls can fail (the game's database or console is away): catch and say so on the page.

## Sharing it

Zip the module's folder. Owners add it in Admin -> Site -> Modules -> Add a module. A module is program code that runs
with the site's rights.

## Scripts and the browser's rules

Every page of the site is sent with a Content-Security-Policy (`app/Http/Middleware/SecurityHeaders.php`): scripts,
fonts, video and connections come from the site itself only. So:

- no inline `<script>` and no `onclick=`-style attributes: put the script in a file of your assets folder and link it;
- nothing loaded from another site (a CDN, a font service, an analytics script); pictures over https are allowed;
- inline `style=` and `<style>` work.
