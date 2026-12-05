<?php

namespace Modules\VoteShop;

use App\Models\User;
use Modules\VoteShop\Models\PointEntry;

/** A player's points: every change is a line in point_entries, the balance is their sum. */
class Points
{
    public static function balance(User $user): int
    {
        return (int) PointEntry::where('user_id', $user->id)->sum('amount');
    }

    public static function add(User $user, int $amount, string $reason): void
    {
        PointEntry::create(['user_id' => $user->id, 'amount' => $amount, 'reason' => mb_substr($reason, 0, 255)]);
    }
}
