<?php

namespace App\Game\Drivers\ArgusCore;

use App\Game\Contracts\Accounts;
use App\Game\Contracts\Characters;
use App\Game\Contracts\Console;
use App\Game\Contracts\GameDriver;
use App\Game\Contracts\Moderation;
use App\Game\Drivers\SoapConsole;
use App\Game\GameManager;
use App\Models\Realm;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/** ArgusCore: World of Warcraft 7.3.5 (Legion), a TrinityCore descendant with Battle.net accounts. */
class ArgusCoreDriver implements GameDriver
{
    public function __construct(private GameManager $game) {}

    public function key(): string
    {
        return 'arguscore';
    }

    public function label(): string
    {
        return 'ArgusCore (Legion 7.3.5)';
    }

    public function accounts(): Accounts
    {
        return new ArgusAccounts($this->game->login());
    }

    public function characters(Realm $realm): Characters
    {
        return new ArgusCharacters($this->game->characters($realm));
    }

    public function moderation(): Moderation
    {
        return new ArgusModeration($this->game->login());
    }

    public function console(Realm $realm): ?Console
    {
        $soap = (array) $realm->soap;
        if (empty($soap['host']) || empty($soap['username']) || ! $realm->soap_password) {
            return null;
        }
        return new SoapConsole((string) $soap['host'], (int) ($soap['port'] ?? 7878), (string) $soap['username'], (string) $realm->soap_password);
    }

    public function realmList(): array
    {
        return $this->game->login()->table('realmlist')->orderBy('id')->get(['id', 'name', 'address', 'port'])
            ->map(fn ($row) => ['id' => (int) $row->id, 'name' => $row->name, 'address' => $row->address, 'port' => (int) $row->port])->all();
    }

    public function checkLogin(): array
    {
        return $this->check($this->game->login(), ['battlenet_accounts' => ['email', 'srp_version', 'salt', 'verifier'], 'account' => ['username', 'salt', 'verifier', 'battlenet_account'], 'realmlist' => ['name', 'address', 'port']]);
    }

    public function checkCharacters(Realm $realm): array
    {
        return $this->check($this->game->characters($realm), ['characters' => ['guid', 'account', 'name', 'race', 'class', 'level', 'online'], 'guild' => ['guildid', 'name']]);
    }

    /** Sentences about what stops this database from being used; empty when all tables and columns are there. */
    private function check(ConnectionInterface $db, array $tables): array
    {
        try {
            $db->getPdo();
        } catch (Throwable $e) {
            return [__('The database does not answer: :reason', ['reason' => $e->getMessage()])];
        }
        $problems = [];
        foreach ($tables as $table => $columns) {
            try {
                $have = array_map('strtolower', $db->getSchemaBuilder()->getColumnListing($table));
            } catch (Throwable) {
                $have = [];
            }
            if (! $have) {
                $problems[] = __('The table ":table" is missing: is this the right database?', ['table' => $table]);
                continue;
            }
            if ($missing = array_diff(array_map('strtolower', $columns), $have)) {
                $problems[] = __('The table ":table" has no :columns: this does not look like an ArgusCore database.', ['table' => $table, 'columns' => implode(', ', $missing)]);
            }
        }
        return $problems;
    }
}
