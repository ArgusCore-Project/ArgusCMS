<?php

namespace App\Game\Data;

use Illuminate\Support\Carbon;

/** A player's account on the game server (for ArgusCore: the Battle.net account). */
class GameAccount
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly ?Carbon $joinedAt = null,
        public readonly ?Carbon $lastLogin = null,
        public readonly ?string $lastIp = null,
        public readonly bool $locked = false,
        public readonly bool $banned = false,
        /** @var int[] the ids of its game accounts (the `account` rows characters belong to) */
        public readonly array $gameAccountIds = [],
    ) {}
}
