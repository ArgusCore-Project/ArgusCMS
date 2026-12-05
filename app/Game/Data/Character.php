<?php

namespace App\Game\Data;

use App\Game\Lore;

/** A character, as every driver hands it out. */
class Character
{
    public function __construct(
        public readonly int $guid,
        public readonly string $name,
        public readonly int $race,
        public readonly int $class,
        public readonly int $gender,
        public readonly int $level,
        public readonly bool $online = false,
        public readonly int $accountId = 0,
        public readonly ?int $guildId = null,
        public readonly ?string $guildName = null,
        public readonly int $kills = 0,
        public readonly int $playedSeconds = 0,
        public readonly int $money = 0,
        public readonly int $zone = 0,
        public readonly int $map = 0,
        public readonly ?int $lastSeen = null,
        /** Anything more a driver knows (achievement points, item level...) */
        public readonly array $extra = [],
    ) {}

    public function raceName(): string
    {
        return Lore::race($this->race);
    }

    public function className(): string
    {
        return Lore::className($this->class);
    }

    public function faction(): string
    {
        return Lore::faction($this->race);
    }

    /** A CSS-safe key for the class colour: "death-knight". */
    public function classKey(): string
    {
        return Lore::classKey($this->class);
    }
}
