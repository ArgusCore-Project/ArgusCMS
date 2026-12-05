<?php

namespace Tests\Support;

use App\Game\Contracts\Characters;
use App\Game\Data\Character;
use App\Game\Data\GameAccount;
use Illuminate\Support\Collection;

class FakeCharacters implements Characters
{
    public function __construct(private FakeDriver $driver) {}

    public function ofAccount(GameAccount $account): Collection { return collect($this->driver->characters)->filter(fn ($c) => in_array($c->accountId, $account->gameAccountIds))->values(); }
    public function find(int $guid): ?Character { return collect($this->driver->characters)->firstWhere('guid', $guid); }
    public function findByName(string $name): ?Character { return collect($this->driver->characters)->first(fn ($c) => strcasecmp($c->name, $name) === 0); }
    public function search(string $term, int $limit = 20): Collection { return collect($this->driver->characters)->filter(fn ($c) => stripos($c->name, $term) === 0)->values(); }
    public function top(string $by = 'level', int $limit = 50): Collection { return collect($this->driver->characters)->sortByDesc($by === 'kills' ? 'kills' : ($by === 'played' ? 'playedSeconds' : 'level'))->values()->take($limit); }
    public function online(int $limit = 100): Collection { return collect($this->driver->characters)->where('online', true)->values(); }
    public function onlineCount(): int { return $this->online()->count(); }
    public function total(): int { return count($this->driver->characters); }
    public function equipment(int $guid): array { return [['slot' => 0, 'item' => 151800, 'itemLevel' => null]]; }
    public function skills(int $guid): array { return []; }
    public function achievementCount(int $guid): int { return 3; }
    public function guild(int $id): ?array { return $id === 5 ? ['id' => 5, 'name' => 'Army of the Light', 'leader' => 1, 'created' => 1700000000, 'motd' => '', 'members' => collect($this->driver->characters)->where('guildId', 5)->values()] : null; }
    public function guilds(int $limit = 50): Collection { return collect([['id' => 5, 'name' => 'Army of the Light', 'members' => 1]]); }
}
