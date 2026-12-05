<?php

namespace Tests\Support;

use App\Game\Contracts\Accounts;
use App\Game\Contracts\Characters;
use App\Game\Contracts\Console;
use App\Game\Contracts\GameDriver;
use App\Game\Contracts\Moderation;
use App\Game\Data\Character;
use App\Game\Data\GameAccount;
use App\Models\Realm;
use Illuminate\Support\Collection;
use RuntimeException;

/** A game server kept in memory: accounts, characters, bans and a console that records what it was told. */
class FakeDriver implements Accounts, Console, GameDriver, Moderation
{
    /** @var array<int, array{email: string, password: string}> */
    public array $accounts = [];

    /** @var Character[] */
    public array $characters = [];

    public array $bans = [];

    public array $commands = [];

    public bool $down = false;

    public bool $consoleFails = false;

    /** The command goes out but no answer comes back in time: nobody knows whether it ran. */
    public bool $consoleUnclear = false;

    public function key(): string { return 'fake'; }
    public function label(): string { return 'Fake server'; }
    public function accounts(): Accounts { $this->up(); return $this; }
    public function characters(Realm $realm): Characters { $this->up(); return new FakeCharacters($this); }
    public function moderation(): Moderation { return $this; }
    public function console(Realm $realm): ?Console { return $this; }
    public function realmList(): array { return [['id' => 1, 'name' => 'Fake', 'address' => '127.0.0.1', 'port' => 8085]]; }
    public function checkLogin(): array { return []; }
    public function checkCharacters(Realm $realm): array { return []; }

    private function up(): void
    {
        if ($this->down) {
            throw new \PDOException('gone away');
        }
    }

    public function find(string $email): ?GameAccount
    {
        foreach ($this->accounts as $id => $row) {
            if ($row['email'] === strtoupper($email)) {
                return $this->findById($id);
            }
        }
        return null;
    }

    public function findById(int $id): ?GameAccount
    {
        return isset($this->accounts[$id]) ? new GameAccount($id, $this->accounts[$id]['email'], banned: isset($this->bans[$id]), gameAccountIds: [$id * 10]) : null;
    }

    public function create(string $email, string $password): GameAccount
    {
        if ($this->find($email)) {
            throw new RuntimeException('taken');
        }
        $id = count($this->accounts) + 1;
        $this->accounts[$id] = ['email' => strtoupper($email), 'password' => $password];
        return $this->findById($id);
    }

    public function verify(string $email, string $password): bool
    {
        $account = $this->find($email);
        return $account !== null && $this->accounts[$account->id]['password'] === $password;
    }

    public function setPassword(int $id, string $password): void { $this->accounts[$id]['password'] = $password; }
    public function maxPasswordLength(): int { return 128; }

    public function isBanned(int $accountId): bool { return isset($this->bans[$accountId]); }
    public function bans(int $limit = 100): array { return array_values($this->bans); }
    public function ban(int $accountId, int $seconds, string $reason, string $by): void { $this->bans[$accountId] = ['account' => $accountId, 'email' => $this->accounts[$accountId]['email'] ?? '', 'from' => time(), 'until' => $seconds ? time() + $seconds : null, 'by' => $by, 'reason' => $reason]; }
    public function unban(int $accountId): void { unset($this->bans[$accountId]); }

    public function run(string $command): string
    {
        if ($this->consoleFails) {
            throw new RuntimeException('console away');
        }
        $this->commands[] = $command;
        if ($this->consoleUnclear) {
            throw new \App\Game\ConsoleUnclear('no answer in time');
        }
        return 'ok';
    }
}
