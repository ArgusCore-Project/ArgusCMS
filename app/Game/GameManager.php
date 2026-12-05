<?php

namespace App\Game;

use App\Game\Contracts\GameDriver;
use App\Game\Drivers\ArgusCore\ArgusCoreDriver;
use App\Models\Realm;
use App\Support\Settings;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The way to the game server: which driver the site uses, and the database connections to the server's own
 * databases (made at run time from what the owner entered; nothing of it is in config files).
 */
class GameManager
{
    /** @var array<string, callable(): GameDriver> */
    private array $factories = [];

    /** @var array<string, GameDriver> */
    private array $drivers = [];

    public function __construct()
    {
        $this->extend('arguscore', fn () => new ArgusCoreDriver($this));
    }

    public function extend(string $key, callable $factory): void
    {
        $this->factories[$key] = $factory;
        unset($this->drivers[$key]);
    }

    /** @return array<string, string> key => label, for a choice in the admin */
    public function available(): array
    {
        $list = [];
        foreach (array_keys($this->factories) as $key) {
            $list[$key] = $this->driver($key)->label();
        }
        return $list;
    }

    public function driver(?string $key = null): GameDriver
    {
        $key ??= (string) Settings::get('game.driver', 'arguscore');
        if (! isset($this->factories[$key])) {
            throw new InvalidArgumentException("No game driver \"$key\" is installed.");
        }
        return $this->drivers[$key] ??= ($this->factories[$key])();
    }

    /** The connection to the server's login database (settings game.auth). */
    public function login(): ConnectionInterface
    {
        return $this->connect('game_login', (array) Settings::get('game.auth', []), Settings::secret('game.auth_password'));
    }

    /** The connection to a realm's characters database. */
    public function characters(Realm $realm): ConnectionInterface
    {
        return $this->connect('game_characters_'.$realm->id, (array) $realm->characters, $realm->characters_password);
    }

    /** A connection to a MySQL/MariaDB database from typed values; also used by the setup wizard to try what was typed. */
    public function connect(string $name, array $values, ?string $password): ConnectionInterface
    {
        config(["database.connections.$name" => [
            'driver'    => 'mysql',
            'host'      => (string) ($values['host'] ?? '127.0.0.1'),
            'port'      => (int) ($values['port'] ?? 3306),
            'database'  => (string) ($values['database'] ?? ''),
            'username'  => (string) ($values['username'] ?? ''),
            'password'  => (string) $password,
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
            'strict'    => false,
            'options'   => extension_loaded('pdo_mysql') ? [\PDO::ATTR_TIMEOUT => 4] : [],
        ]]);
        DB::purge($name);
        return DB::connection($name);
    }

    /** Whether the realm's world server answers on its port. Asked at most once a minute. */
    public function isOnline(Realm $realm): bool
    {
        return (bool) Cache::remember('realm.online.'.$realm->id, 60, function () use ($realm) {
            $socket = @fsockopen($realm->address, (int) $realm->port, $code, $message, 1.5);
            if ($socket) {
                fclose($socket);
            }
            return (bool) $socket;
        });
    }

    /** How many characters are in the world right now; null when the database cannot be read. */
    public function onlineCount(Realm $realm): ?int
    {
        return Cache::remember('realm.players.'.$realm->id, 60, function () use ($realm) {
            try {
                return $this->driver($realm->driver)->characters($realm)->onlineCount();
            } catch (\Throwable) {
                return null;
            }
        });
    }
}
