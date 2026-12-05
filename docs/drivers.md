# Writing a driver for other server software

The site knows a game server only through `App\Game\Contracts\GameDriver`. ArgusCore's driver is in
`app/Game/Drivers/ArgusCore/`; a driver for another core is a module that registers one more:

```php
class Provider extends \App\Modules\ModuleServiceProvider
{
    protected function start(): void
    {
        app(\App\Game\GameManager::class)->extend('azerothcore', fn () => new AzerothCoreDriver(app(\App\Game\GameManager::class)));
    }
}
```

It then appears as "Server software" in the settings and for each realm (realms of different software can be mixed
for characters; accounts come from the one driver chosen in the settings).

A driver implements:

| Contract | What |
|---|---|
| `GameDriver` | its key and name, the realm list, checks of the two databases, and the four below |
| `Accounts` | find, create, verify a password, set a password |
| `Characters` | of an account, by name, search, rankings, online, equipment, skills, guilds |
| `Moderation` | bans: list, ban, lift |
| `Console` | run a command in the running server (`App\Game\Drivers\SoapConsole` fits the TrinityCore family) |

Connections: `$game->login()` is the login database from the settings, `$game->characters($realm)` the realm's
characters database. `App\Game\Srp6` has the password verifiers of the TrinityCore family (game account, Battle.net
versions 1 and 2). Hand out `App\Game\Data\GameAccount` and `Character` objects only, never rows.
