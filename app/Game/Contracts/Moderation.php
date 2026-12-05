<?php

namespace App\Game\Contracts;

/** Bans on the game server, by the account id GameAccount carries. */
interface Moderation
{
    public function isBanned(int $accountId): bool;

    /** [['account' => id, 'email' =>, 'from' => timestamp, 'until' => timestamp|null, 'by' =>, 'reason' =>], ...] active ones */
    public function bans(int $limit = 100): array;

    /** $seconds 0 = until lifted */
    public function ban(int $accountId, int $seconds, string $reason, string $by): void;

    public function unban(int $accountId): void;
}
