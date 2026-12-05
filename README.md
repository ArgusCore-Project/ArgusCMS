# ArgusCMS

A website for [ArgusCore](https://github.com/ArgusCore-Project/ArgusCore) servers (World of Warcraft: Legion, 7.3.5),
built on Laravel 12 with a Filament admin panel. Small core, everything else a module; the whole look is a theme.

**The core**: a setup wizard in the browser, one account for website and game (registering creates the Battle.net and
game account; players from before the website sign in with their game login), news with comments, pages, realm status,
the player's account page, and the admin panel (news, pages, accounts, realms, settings, modules, themes).

**Modules that come with it** (each chosen in the setup wizard, switched on or off later without losing data):

| Module | What it adds |
|---|---|
| Armory | Characters, guilds, rankings, who is online |
| Forums | Boards, topics, replies; pin, lock and hide for the team |
| Vote and shop | Points for voting on toplists, spent on items sent by in-game mail |
| Game admin tools | Bans, online players and the server console in the admin; unstuck and revive for players |

**Themes**: `argus` comes with it. More are folders in `themes/` or archives uploaded in the admin; how to write one
is in `docs/themes.md`.

## Install

Needs PHP 8.2+ with `pdo_mysql`, `mbstring`, `openssl`, `zip` and `gmp` or `bcmath`, and Composer.

```bash
composer install --no-dev --optimize-autoloader
```

Point the web server at `public/`, give its user write access to `storage/`, `bootstrap/cache/`, `.env` (or the
folder, so it can be made), and to `modules/` and `themes/` if they should be uploadable in the admin. Open the site:
the wizard does the rest. There is no build step and no Node.

The game server's database user needs all rights on the login database (`auth`) and reading rights on each
characters database. Tools that act in the running game (shop delivery, unstuck, the console) need the world server's
SOAP console: `SOAP.Enabled = 1` in `worldserver.conf`, then Admin -> Game -> Realms -> Remote console.

## Try it

```bash
docker compose -f dev/compose.yml up -d     # http://localhost:8095, see the comments in that file
php artisan test
```

## Write your own

- [A module](docs/modules.md)
- [A theme](docs/themes.md)
- [A driver for other server software](docs/drivers.md)

## Good to know

- The site never stores a game password. It stores what the server stores: an SRP6 verifier, computed the way
  ArgusCore does (`app/Game/Srp6.php`).
- Votes are counted when the player is sent to the toplist; the toplist is not asked whether the vote was cast.
- Items in the armory are shown by their number with a link (Legion keeps item names in the client's data, not in the
  server's database). The link's address is the setting `armory.item_url`.

## Security

`SECURITY_AUDIT_REPORT.md` is the audit of 2026-12-05: what was checked, found and fixed, and what is still open.
`docs/hosting.md` says how to put the site on a server. Found a weakness? Please report it to the maintainers in
private before opening a public issue.

## Licence

GNU General Public License, version 3 or later (`LICENSE`). World of Warcraft is a trademark of Blizzard
Entertainment; this project is not connected to Blizzard.
