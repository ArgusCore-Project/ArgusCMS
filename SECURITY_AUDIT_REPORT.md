# ArgusCMS security audit

Date: 2026-12-05. Scope: the whole source tree of this repository (core, the four bundled modules, the three themes,
the setup wizard, `dev/`), reviewed by reading it, plus active tests against the Docker test copy only
(a private address). Nothing was sent to the public site, a real game server, a toplist or a mail
server. The test database was backed up before the one test that wrote to it; the three synthetic accounts that
test made were removed again.

This report does not say the application is free of weaknesses. It says what was looked at, what was found, what was
changed and what was not checked.

## A. Summary

| | Count |
|---|---|
| Critical | 0 |
| High | 2 (both fixed) |
| Medium | 7 (all fixed) |
| Low | 9 (all fixed) |
| Accepted / by design, documented | 9 |

The two serious findings:

1. **An administrator could take over the game server's logins** (F-01). The Realms page was open to every
   administrator, not only the owner. Pointing a realm's console or database at a host of their own makes the site
   send the stored console and database passwords there.
2. **Links in e-mails followed whatever address a request claimed** (F-02). A "forgot password" request sent with a
   forged Host header produced a mail whose link led to the attacker's host, carrying the victim's reset token. The
   sitemap was kept for 30 minutes with the forged address as well.

Before the fixes, 18 of the 31 new security tests failed on the code as it was (the evidence for the findings below).
After the fixes all 77 tests pass (45 that existed, 32 new), and the browser pass over 36 pages reports no script
error, no blocked resource and no request to another site.

A second pass on the same day (section I) closed most of what the first left open, including the three things that
first needed the owner's hand: the site's address, the proxy setting and PHP's built-in server. After it, 86 tests pass.

## B. Findings

Severity is my judgement of impact times how easy it is, for a site of this kind. "Test" names the regression test
in `tests/Feature/SecurityTest.php` unless another file is named.

### F-01 Administrators could redirect the game server's stored passwords — High — fixed
- CWE-269 (improper privilege management), CWE-918 (SSRF).
- Where: `app/Filament/Resources/Realms/RealmResource.php` (no access rule; now `:35`).
- Evidence: `/admin/realms` answered 200 for a rank-2 administrator. The form edits the console's host and the
  characters database's host while the passwords stay stored; the next console command or page view connects to the
  new host with them. The same fields let an administrator make the server connect to any internal address.
- Fix: Realms is the owner's, like Settings, Modules and Themes.
- Test: `test_each_rank_reaches_only_its_own_part_of_the_admin_panel`.

### F-02 Host header poisoning of e-mail links and the kept sitemap — High — fixed
- CWE-640 (weak password recovery), CWE-644, CWE-349.
- Where: reset links (Laravel's default, built from the request), `AuthController` confirmation link,
  `app/Support/Seo.php` sitemap cache.
- Evidence: the test posts `/forgot-password` under `http://evil.example`; the mail's link started with
  `http://evil.example/reset-password/<token>`. The sitemap test got the forged host back from the cache.
- Fix: new `app/Support/SiteUrl.php`. Links that leave the site use the address the owner saved (Settings, "The
  site's address"), else `APP_URL` unless it is still localhost; never the request's. When an address is saved, every
  link is written with it (`AppServiceProvider.php:77`). The sitemap is kept only for the known address
  (`Seo.php:225`). `TRUSTED_HOSTS` in `.env` makes the site refuse other names altogether (`bootstrap/app.php:21`).
- Remaining: with no saved address and `APP_URL` at localhost, the request's address is still used. See G.
- Tests: `test_a_password_link_never_carries_the_address_a_request_claims`,
  `test_the_sitemap_is_not_kept_for_an_address_the_site_does_not_know`.

### F-03 An administrator could edit the owner and other administrators — Medium — fixed
- CWE-285. Where: `UserResource.php`, `app/Models/User.php`.
- Evidence: `UserResource::canEdit($owner)` was true for an administrator; setting the owner's "muted until" shuts
  the owner out of the panel. The rank field was only disabled in the form, not refused by the server.
- Fix: `canEdit` allows lower ranks only (`UserResource.php:32`); the model itself refuses a rank change by anyone
  but an owner, a change of one's own rank, and changes to someone of equal or higher rank (`User.php:47`).
  Creating and deleting accounts in the panel is off (accounts come from registering).
- Test: `test_an_administrator_cannot_touch_the_owner_or_give_ranks`.

### F-04 Sessions stayed signed in after a password change — Medium — fixed
- CWE-613. Where: `bootstrap/app.php` (no `AuthenticateSession`).
- Evidence: after the password was changed elsewhere, the old session still opened `/account`.
- Fix: `AuthenticateSession` in the web group (`bootstrap/app.php:19`); the session id is renewed on a password change.
- Test: `test_a_new_password_ends_the_sessions_signed_in_with_the_old_one`.

### F-05 Password guessing was limited per address only — Medium — fixed
- CWE-307. Where: `AuthController.php`.
- Evidence: 20 wrong passwords for one account from 20 addresses, then the right one was accepted.
- Fix: 20 wrong passwords per account per hour, whatever the address (`AuthController.php:30`), on top of the
  existing 8 a minute per address. The message is the same for addresses nobody registered.
- Trade-off, accepted: somebody can keep an account's sign-in blocked by guessing on purpose. "Forgot your password"
  still works, and the block ends after an hour.
- Tests: `test_wrong_passwords_for_one_account_stop_being_tried_whatever_address_they_come_from`,
  `test_one_address_tries_only_so_often_and_a_forwarded_header_does_not_change_that`; live: nine sign-ins in a row
  answered 302 eight times, then 429.

### F-06 No way to tell the site about a reverse proxy — Medium — fixed (needs configuration)
- CWE-348. Where: `bootstrap/app.php`, `config/argus.php`.
- Effect: behind a proxy every visitor has the proxy's address, so the limits per address (sign-in, three new
  accounts a day, votes) are shared by everybody, and the site does not know a page came over https (no Secure
  cookie, http links).
- Fix: `TRUSTED_PROXIES` in `.env` (`AppServiceProvider.php:26`). Forwarded headers are ignored without it (tested).
  Settings and "Search and bots" show a red notice when a request arrives with forwarded headers and no proxy is set.

### F-07 No security headers, no Content-Security-Policy — Medium — fixed
- CWE-693, CWE-1021. Where: new `app/Http/Middleware/SecurityHeaders.php`.
- Fix: every answer carries `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`,
  and over https `Strict-Transport-Security` and `Cross-Origin-Opener-Policy`. The site's own pages get
  `default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'; ...`:
  no `unsafe-eval`, no inline scripts. `style-src` keeps `'unsafe-inline'` because themes style inline.
  PHP's `X-Powered-By` version header is removed.
- Limit, on purpose: the admin panel (Filament, Livewire, Alpine) needs inline and evaluated scripts, so it gets
  every header but the script rule. An XSS inside the panel would not be stopped by the policy.
- Test: `test_pages_carry_the_headers_that_keep_other_sites_and_scripts_out`; browser pass: no violation on any page,
  the Felforged effects (5 canvases) run.

### F-08 The shop's item list was any administrator's — Medium (design) — fixed, reversible
- CWE-269. Where: `ShopItemResource.php:34`, `PointEntryResource.php:33`.
- Effect: an administrator could list any game item id at one point and give themselves points: the console then
  sends that item. A path from "administrator of the website" to "any item in the game".
- Fix: shop items are the owner's; lines of the points ledger are changed or removed by the owner only
  (administrators still add a correcting line). This is a decision about your team: say so if administrators should
  keep it, it is two methods.

### F-09 The admin panel asked ui-avatars.com for pictures — Medium (privacy) — fixed
- CWE-359. Found by the browser pass: every panel page requested `ui-avatars.com` with the team member's name.
- Fix: the avatar is drawn by the site itself (`User.php:77`).
- Test: `test_the_admin_panel_asks_no_other_site_for_anything`.

### F-10 Vote points once per account, not per address — Low — fixed
- CWE-799. One person with several accounts collected each site's points several times.
- Fix: once per player and once per address per waiting time (`VoteController.php:22`).
- Remaining, by design: the toplist is never asked whether the vote was cast; the points are for the visit.
- Test: `test_one_address_gets_a_sites_vote_points_once_however_many_accounts_it_has`.

### F-11 A shop delivery with no answer was refunded — Low — fixed
- CWE-841. Where: `ShopController.php:88`, `SoapConsole.php:31`.
- Effect: when the game server took the command and the answer timed out, the points came back although the item
  may have gone out; a failed database write after the delivery did the same.
- Fix: taking the points and writing the order is one transaction; an unanswered delivery becomes status `unclear`
  with no refund (shown to the player with the order number and to the team in yellow); a database error after a
  delivery no longer refunds. Item and site names put into the console command lose quotes and line breaks.
- Not verified: the timeout detection reads the HTTP client's connection details and was only exercised with the
  test double, not against a real SOAP server.
- Test: `test_a_delivery_nobody_can_be_sure_of_is_not_paid_back_by_itself`.

### F-12 Pictures and links in what players write — Low — fixed
- CWE-829, CWE-200. Comments and forum posts could embed a picture from any host (every reader's browser fetches
  it: tracking), links carried search-engine weight, and nesting was unlimited.
- Fix: `Markdown::userHtml` (`Markdown.php:37`): a picture becomes a link, outside links get
  `rel="nofollow noopener noreferrer"`, nesting stops at 12 levels. News and pages (written by the team) keep pictures.
- Tests: `test_what_players_write_cannot_carry_scripts_trackers_or_search_engine_bait`,
  `test_text_nested_absurdly_deep_is_still_rendered_at_once`.

### F-13 Armory pages asked the game database without limit — Low — fixed
- CWE-400. Rankings and counts ran over all characters on every view.
- Fix: 120 requests a minute per address (`modules/Armory/routes/web.php:7`) and the lists are read once a minute
  (`ArmoryController.php:57`). Sitemap and robots.txt have the same limit.

### F-14 Console commands were logged with typed passwords — Low — fixed
- CWE-532. `account set password ...` went into the log as typed.
- Fix: `ServerConsole::forLog` (`ServerConsole.php:67`) blanks passwords; the console and every module/theme action
  re-check the owner on each call.
- Test: `test_the_console_keeps_passwords_out_of_the_log`.

### F-15 An SVG opened by itself could run its script — Low — fixed
- CWE-79. Uploaded or theme SVGs are served from the site's own address.
- Fix: every served file carries a sandbox policy (`ThemeAssetController.php:57`).
- Test: `test_only_files_of_known_kinds_inside_their_folder_are_handed_out`.

### F-16 Game-account password cut at 16 letters, the server cuts at 16 bytes — Low — fixed
- CWE-436. Only passwords with non-ASCII letters among the first 16 were affected: the website's verifier for the
  game account then differed from the one the server computes.
- Fix: bytes (`ArgusAccounts.php:82`). The algorithm is unchanged.
- Existing accounts made with such a password keep the old verifier until the password is next changed. No
  migration was run; say so if you want one prepared.
- Test: `tests/Feature/GameDatabaseTest.php`, `test_the_game_accounts_password_is_cut_where_the_server_cuts_it`.

### F-17 Module and theme archives had no size limit — Low — fixed
- CWE-409. Owner only. Fix: at most 5000 files and 300 MB unpacked (`PackageZip.php:16`).
- Test: `test_an_archive_that_unpacks_to_far_more_than_it_weighs_is_refused`.

### F-18 Armory search relied on the database's backslash setting — Low — fixed
- CWE-89 (hardening; no injection was possible, the value was bound). A typed `%` could act as a wildcard on a
  database with another escape setting. Fix: an explicit escape sign (`ArgusCharacters.php:71`).
- Test: `GameDatabaseTest`, `test_what_is_typed_into_the_armory_stays_a_value`.

### Added: a security log
`app/Support/Audit.php` writes failed sign-ins, refused accounts, team sign-ins, password changes, rank changes,
mutes, game bans, console commands, module and theme changes and the site address to
`storage/logs/security-<day>.log` (90 days). No password, token or session id.

## C. Risk table

| ID | Finding | Severity | Status |
|---|---|---|---|
| F-01 | Realms open to administrators | High | Fixed |
| F-02 | Host header in mail links and sitemap | High | Fixed; set the address (G) |
| F-03 | Administrator edits owner, rank | Medium | Fixed |
| F-04 | Sessions outlive a password change | Medium | Fixed |
| F-05 | Guessing limited per address only | Medium | Fixed |
| F-06 | No trusted proxy setting | Medium | Fixed; set it (G) |
| F-07 | No security headers / CSP | Medium | Fixed; panel without script rule |
| F-08 | Shop items by any administrator | Medium | Fixed (your decision) |
| F-09 | Panel asks ui-avatars.com | Medium | Fixed |
| F-10 | Votes per account only | Low | Fixed; no proof of vote remains |
| F-11 | Unclear delivery refunded | Low | Fixed; not tried with real SOAP |
| F-12 | Player Markdown: pictures, links | Low | Fixed |
| F-13 | Armory without limit | Low | Fixed |
| F-14 | Passwords in console log | Low | Fixed |
| F-15 | SVG scripts | Low | Fixed |
| F-16 | 16 letters vs 16 bytes | Low | Fixed for new passwords |
| F-17 | Archive size | Low | Fixed |
| F-18 | LIKE escape | Low | Fixed |

## D. What was looked at

| Area | How | Result |
|---|---|---|
| Routes (61) and middleware | read, live requests | F-02, F-06, F-07, F-13 |
| Sign-in, registration, reset, sessions | read, tests, live | F-04, F-05; session id renewed at sign-in, sign-out ends it |
| SRP6 | read against ArgusCore's `SRP6.cpp` and `BattlenetAccountMgr.cpp`, tests on a real SQL schema, three accounts made in the test game database and recomputed | matches; F-16 |
| Ranks and the admin panel | read every resource and page, tests per rank | F-01, F-03, F-08 |
| SQL | read every query, injection strings on a real database | values are bound everywhere; F-18 |
| XSS | read every view, payloads in forum, comments, character and guild names, search | escaped; F-12, F-15 |
| CSRF | read, live POSTs without token | 419 on every form; a cross-site POST with a cookie is refused |
| SSRF | read (realm status check, console, wizard) | reachable by the owner only after F-01 |
| File serving and uploads | read, traversal requests live and in tests | nothing outside the folders; `.env`, logs, `vendor`, `.git` answer 404 |
| Module and theme archives | read, crafted archives | cannot leave their folder; F-17 |
| Setup wizard | read, tests, live | closed (404) after setup |
| Each module (Armory, Forums, VoteShop, GameAdmin) | read all of them | F-08, F-10, F-11, F-13, F-14; forum rights hold |
| Themes | read views and scripts | no inline script, no HTML built from data |
| Secrets | read config, `.env.example`, grep for keys | none in the source; realm passwords stored encrypted |
| Dependencies | `composer audit` | no advisory reported on 2026-12-05 |
| Logs and error pages | read, live | no stack trace or query shown to visitors |
| Docker test setup | read `dev/compose.yml`, checked published ports | database not published; see G |

## E. Tests run

- PHPUnit on the test server, in a container: **77 tests, 652 assertions, all pass.** New:
  `tests/Feature/SecurityTest.php` (24) and `tests/Feature/GameDatabaseTest.php` (8).
- Baseline before any fix: 31 new tests, 18 failing. Three of those failures were not weaknesses of the site and
  the tests were corrected: a guild id the test double does not have, SQLite ending a search term at a NUL byte, and
  the NUL case in item 10 of section F. The other 15 are the findings above.
- Live, by request: headers; POST without token on eight routes (419); forged Host on a page that is not kept;
  20 file and traversal addresses (404 except the three public files); error page; HTTP methods; nine sign-ins (429).
- Browser (Playwright, Chromium): 12 public pages as a visitor, a new account, its rights (403 on the panel),
  sign-out, wrong and right password, then the owner on 17 panel pages and the console. 36 pages as expected, no
  problem reported.
- `composer audit`.

## F. Not checked, and what remains

Not checked:
- **The public site**: not in scope of the first pass (see section I).
- **A real game client signing in** with an account the website made. The verifiers equal what the site's own
  implementation computes and that was compared with the server's source by reading; no client logged in.
- **A real SOAP console**: the test copy has none set up. Delivery, the console page and F-11's timeout detection
  ran against the test double only.
- **Real mail delivery**, and a toplist's behaviour.
- **Load**: no flood or stress test was run.
- Advisories published after my knowledge ends (mid-2026) are covered only by what `composer audit` reported today.
- PHP, MySQL and the host's own configuration.

Accepted or by design:
1. Modules and themes are PHP and Blade code the owner installs: installing one is running its code. Archives are
   not signed.
2. Before setup, whoever reaches the wizard first owns the site, and the wizard connects to the database host typed
   into it. Run setup before the address is public.
3. Vote points need no proof of the vote (F-10).
4. Registration tells whether an e-mail address is taken; response time can too.
5. An account banned in the game can still sign in to the website (it can be muted there separately).
6. The password rule is eight characters, nothing more; there is no second factor, also not for the team.
7. The bot check's timestamp can be reused for two hours; the limit of new accounts per address is what holds.
8. The admin panel has no script policy (F-07).
9. The per-account limit lets someone block a known account's sign-in for an hour (F-05).
10. A password followed by NUL bytes gives the same verifier as the password alone. That is how HMAC treats a short
    key (the game's PBKDF2 step), the game server behaves the same, and it opens nothing without the password.

## G. Before the site is public

To do by hand:
1. **Open Admin -> Site -> Settings on the public address and save it as "The site's address".** Until then mails
   link to the address in `APP_URL`, which on the test copy is a private address: reset links would not open for
   players. This is a change of behaviour from this audit.
2. **Behind a proxy: `TRUSTED_PROXIES=<the proxy's address>`** in `.env`, and `TRUSTED_HOSTS=<the site's names>`.
3. **Do not serve it with `php -S`** (what `dev/compose.yml` does): use nginx or Caddy with PHP-FPM, document root
   `public/`.
4. https only, then `SESSION_SECURE_COOKIE=true`.
5. `.env` readable by the web user only (`chmod 600`). `APP_DEBUG=false` (it is).
6. The site's database user with rights on the site's database only; the game database user with only what the
   driver needs (select on characters; select, insert, update, delete on the account tables).
7. The SOAP console reachable from the website's host only, with an account made for it.
8. Run setup before pointing the public name at the server.
9. Back up `.env` (the key decrypts the stored realm passwords) and the database.
10. Run `composer audit` when updating.
11. Read `storage/logs/security-*.log` now and then, or send it to whatever watches your logs.

## H. What changed

New: `app/Support/SiteUrl.php`, `app/Support/Audit.php`, `app/Game/ConsoleUnclear.php`,
`app/Http/Middleware/SecurityHeaders.php`, `tests/Feature/SecurityTest.php`, `tests/Feature/GameDatabaseTest.php`.

Changed: `bootstrap/app.php`, `config/argus.php`, `config/logging.php`, `.env.example`, `.gitignore`, `phpunit.xml`,
`routes/web.php`, `app/Providers/AppServiceProvider.php`, `app/Models/User.php`, `app/Models/Comment.php`,
`app/Http/Controllers/{AuthController,AccountController,ThemeAssetController}.php`,
`app/Support/{Settings,Seo,Markdown,PackageZip}.php`, `app/Game/Drivers/SoapConsole.php`,
`app/Game/Drivers/ArgusCore/{ArgusAccounts,ArgusCharacters}.php`,
`app/Filament/Pages/{SiteSettings,SearchAndBots,Modules,Themes}.php`,
`app/Filament/Resources/{Realms/RealmResource,Users/UserResource}.php`, the Armory routes and controller, the Forums
post model, VoteShop's two controllers, three resources and shop view, GameAdmin's console and bans pages,
`tests/TestCase.php`, `tests/Support/FakeDriver.php`, `docs/themes.md`, `docs/modules.md`.

No database migration, no change to the SRP6 algorithm, no dependency added or updated, no Node.js. New shop order
status `unclear` is a value in an existing text column.

Behaviour that changed for people:
- administrators no longer see Realms and Shop items, and cannot edit the owner or each other;
- mail links use the saved address or `APP_URL` (G.1);
- a player's embedded picture shows as a link;
- one address gets a toplist's points once, whatever accounts it has;
- other devices are signed out when a password changes;
- themes and modules cannot use inline scripts or load scripts from elsewhere (now in `docs/`).

Nothing is committed.

## I. Second pass: what was left open, and what became of it

Asked to fix what remained, on the same day. 86 tests pass (9 more than above); the browser pass was repeated on the
new server setup with the same result.

### Done on the running copy
| Was open | Now |
|---|---|
| G.1 the site's address | Saved (the public address). The site now knows two addresses: the saved one and the one it was set up under (`SiteUrl::hosts`). Pages opened under either link to themselves, mails and the sitemap use the saved one, and a request under any other name gets links to the saved one. Checked on both addresses and with a forged Host. |
| G.2 the proxy | The log line added for this named it: the test copy is behind Cloudflare and a proxy of its own. `TRUSTED_PROXIES=<that proxy>,cloudflare` is set; "cloudflare" stands for Cloudflare's published ranges (`SiteUrl::CLOUDFLARE`, taken from memory of cloudflare.com/ips: compare them once). The public pages now carry https links, Secure cookies and HSTS. |
| G.3 `php -S` | The copy runs behind nginx with PHP-FPM (`dev/compose.yml`, `dev/nginx.conf`, `dev/php.ini`); only `public/index.php` is run as PHP. `docs/hosting.md` describes a live setup. |
| G.5 `.env` rights | 600 on the copy; the wizard now removes other users' access when it writes the file. |
| F-11 "not tried with real SOAP" | Tried over real sockets with a stand-in server: silence after the command and a nonsense answer give "unclear" (no refund); a refused login and a closed port give "failed" (refund); a proper answer is delivered. Still not a real worldserver. |

### Done in the code
| Was accepted | Now |
|---|---|
| F.2 setup open to whoever comes first | The wizard asks for a setup code from `storage/app/setup-code.txt`; ten wrong codes per address, then a wait. Test: `test_the_setup_wizard_goes_nowhere_without_the_code_from_the_server`. |
| F.4 registration tells whether an address is taken | With the confirmation mail on, a taken address gets the same answer as a new one and its owner a mail (one an hour at most). With it off the form still says so: it cannot do otherwise without a mail. |
| F.5 banned in the game, free on the website | A game-banned player still signs in and reads, but cannot write, vote or use the shop (`User::writeBlock`). |
| F.6 password rule | A letter and a digit, eight or more, no control characters (`app/Support/PasswordPolicy.php`), for new passwords only. |
| F.7 bot check's time reusable | Each opened form counts once. |
| F.10 NUL bytes | Refused by the password rule. |
| F-16 old verifiers | Put right at the account's next sign-in, and only when the stored verifier is exactly the old form (`ArgusAccounts::repairGameVerifier`); logged. |

### Still open, and why
- **A second factor for the team.** It needs new columns on `users` and a change to how the team signs in (they can
  sign in on the site's own page, which would walk past a challenge on the panel's). That is a change to
  authentication and a schema: to be planned and reviewed, not slipped in. Recommended next.
- **Proof of a vote.** Every toplist reports votes its own way (or not at all); it needs a callback per toplist and a
  new column. Until then points are for the visit, once per player and address.
- **The admin panel's script rule** (Filament needs inline and evaluated scripts) and **unsigned modules and themes**
  (installing one is running its code): both by design.
- **The per-account limit can be used to block someone's sign-in for an hour**: the price of the limit.
- **Not checked, as before:** a real game client signing in, a real worldserver's console, real mail delivery, load.
- The public site sends two HSTS headers (the proxy adds its own). Harmless; one of them can go.

### Changes of behaviour from this pass
- Setting up a new site needs the setup code from the server.
- New passwords need a letter and a digit.
- Players banned in the game cannot write, vote or shop on the website.
- `dev/compose.yml` starts nginx and PHP-FPM (services `http` and `web`) instead of PHP's built-in server.
