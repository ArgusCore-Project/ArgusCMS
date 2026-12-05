<?php

namespace App\Game\Drivers\ArgusCore;

use App\Game\Contracts\Moderation;
use Illuminate\Database\ConnectionInterface;

/** Bans: the Battle.net account (stops the sign-in) and each of its game accounts (stops entering the world). */
class ArgusModeration implements Moderation
{
    public function __construct(private ConnectionInterface $db) {}

    private function active($query)
    {
        return $query->where(fn ($q) => $q->whereRaw('b.unbandate > UNIX_TIMESTAMP()')->orWhereColumn('b.unbandate', 'b.bandate'));
    }

    public function isBanned(int $accountId): bool
    {
        return $this->active($this->db->table('battlenet_account_bans as b')->where('b.id', $accountId))->exists();
    }

    public function bans(int $limit = 100): array
    {
        return $this->active($this->db->table('battlenet_account_bans as b')->join('battlenet_accounts as a', 'a.id', '=', 'b.id'))
            ->orderByDesc('b.bandate')->limit($limit)
            ->get(['b.id', 'a.email', 'b.bandate', 'b.unbandate', 'b.bannedby', 'b.banreason'])
            ->map(fn ($row) => [
                'account' => (int) $row->id, 'email' => $row->email, 'from' => (int) $row->bandate,
                'until' => (int) $row->unbandate === (int) $row->bandate ? null : (int) $row->unbandate,
                'by' => $row->bannedby, 'reason' => $row->banreason,
            ])->all();
    }

    public function ban(int $accountId, int $seconds, string $reason, string $by): void
    {
        $seconds = max(0, $seconds);
        $reason = mb_substr($reason, 0, 255);
        $by = mb_substr($by, 0, 50);
        $this->db->transaction(function () use ($accountId, $seconds, $reason, $by) {
            $this->db->table('battlenet_account_bans')->where('id', $accountId)->delete();
            $this->db->insert('INSERT INTO battlenet_account_bans (id, bandate, unbandate, bannedby, banreason) VALUES (?, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + ?, ?, ?)', [$accountId, $seconds, $by, $reason]);
            foreach ($this->db->table('account')->where('battlenet_account', $accountId)->pluck('id') as $game) {
                $this->db->update('UPDATE account_banned SET active = 0 WHERE id = ? AND active != 0', [$game]);
                $this->db->insert('INSERT INTO account_banned (id, bandate, unbandate, bannedby, banreason, active) VALUES (?, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + ?, ?, ?, 1)', [$game, $seconds, $by, $reason]);
            }
        });
    }

    public function unban(int $accountId): void
    {
        $this->db->transaction(function () use ($accountId) {
            $this->db->table('battlenet_account_bans')->where('id', $accountId)->delete();
            foreach ($this->db->table('account')->where('battlenet_account', $accountId)->pluck('id') as $game) {
                $this->db->update('UPDATE account_banned SET active = 0 WHERE id = ? AND active != 0', [$game]);
            }
        });
    }
}
