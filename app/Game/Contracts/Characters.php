<?php

namespace App\Game\Contracts;

use App\Game\Data\Character;
use App\Game\Data\GameAccount;
use Illuminate\Support\Collection;

/** One realm's characters. */
interface Characters
{
    /** @return Collection<int, Character> */
    public function ofAccount(GameAccount $account): Collection;

    public function find(int $guid): ?Character;

    public function findByName(string $name): ?Character;

    /** @return Collection<int, Character> names starting with $term */
    public function search(string $term, int $limit = 20): Collection;

    /** @return Collection<int, Character> the highest by "level", "kills" or "played" */
    public function top(string $by = 'level', int $limit = 50): Collection;

    /** @return Collection<int, Character> */
    public function online(int $limit = 100): Collection;

    public function onlineCount(): int;

    public function total(): int;

    /** Worn items: [['slot' => 0, 'item' => 12345, 'itemLevel' => null], ...] */
    public function equipment(int $guid): array;

    /** [['skill' => 164, 'value' => 700, 'max' => 800], ...] */
    public function skills(int $guid): array;

    public function achievementCount(int $guid): int;

    /** ['id' =>, 'name' =>, 'leader' => guid, 'created' => timestamp, 'motd' =>, 'members' => Collection<Character>] */
    public function guild(int $id): ?array;

    /** @return Collection<int, array{id: int, name: string, members: int}> */
    public function guilds(int $limit = 50): Collection;
}
