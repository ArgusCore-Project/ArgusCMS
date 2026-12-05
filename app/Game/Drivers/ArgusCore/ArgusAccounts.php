<?php

namespace App\Game\Drivers\ArgusCore;

use App\Game\Contracts\Accounts;
use App\Game\Data\GameAccount;
use App\Game\Srp6;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * ArgusCore's accounts: a Battle.net account (battlenet_accounts, signed in with the e-mail address) that owns game
 * accounts (account, named "<id>#1"). Written exactly as the server's own account commands write them.
 */
class ArgusAccounts implements Accounts
{
    /** Bytes, not letters: BattlenetAccountMgr.cpp cuts with std::string::substr(0, MAX_PASS_STR). */
    private const GAME_PASSWORD_LENGTH = 16;

    public function __construct(private ConnectionInterface $db) {}

    public function maxPasswordLength(): int
    {
        return 128;
    }

    public function find(string $email): ?GameAccount
    {
        return $this->make($this->db->table('battlenet_accounts')->where('email', Srp6::upper(trim($email)))->first());
    }

    public function findById(int $id): ?GameAccount
    {
        return $this->make($this->db->table('battlenet_accounts')->where('id', $id)->first());
    }

    private function make(?object $row): ?GameAccount
    {
        if (! $row) {
            return null;
        }
        $banned = $this->db->table('battlenet_account_bans')->where('id', $row->id)
            ->where(fn ($q) => $q->whereRaw('unbandate > UNIX_TIMESTAMP()')->orWhereColumn('unbandate', 'bandate'))->exists();

        return new GameAccount(
            id: (int) $row->id,
            email: (string) $row->email,
            joinedAt: $row->joindate ? Carbon::parse($row->joindate) : null,
            lastLogin: $row->last_login ? Carbon::parse($row->last_login) : null,
            lastIp: $row->last_ip ?: null,
            locked: (bool) $row->locked,
            banned: $banned,
            gameAccountIds: $this->db->table('account')->where('battlenet_account', $row->id)->orderBy('battlenet_index')->pluck('id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function create(string $email, string $password): GameAccount
    {
        $email = Srp6::upper(trim($email));
        if ($email === '' || mb_strlen($email) > 320) {
            throw new RuntimeException(__('This e-mail address is too long for the game server.'));
        }
        if (mb_strlen($password) > $this->maxPasswordLength()) {
            throw new RuntimeException(__('This password is too long for the game server.'));
        }
        if ($this->db->table('battlenet_accounts')->where('email', $email)->exists()) {
            throw new RuntimeException(__('There already is a game account with this e-mail address.'));
        }

        $id = $this->db->transaction(function () use ($email, $password) {
            $salt = Srp6::salt();
            $id = (int) $this->db->table('battlenet_accounts')->insertGetId([
                'email' => $email, 'srp_version' => 2, 'salt' => $salt, 'verifier' => Srp6::bnetV2($email, $password, $salt),
            ]);

            $username = $id.'#1';
            $gameSalt = Srp6::salt();
            $this->db->table('account')->insert([
                'username' => $username,
                'salt' => $gameSalt,
                'verifier' => Srp6::game($username, substr($password, 0, self::GAME_PASSWORD_LENGTH), $gameSalt),
                'reg_mail' => $email, 'email' => $email, 'joindate' => now(),
                'battlenet_account' => $id, 'battlenet_index' => 1,
            ]);
            // What the server does after creating an account: a character count row per realm
            $this->db->statement('INSERT INTO realmcharacters (realmid, acctid, numchars) SELECT realmlist.id, account.id, 0 FROM realmlist, account LEFT JOIN realmcharacters ON acctid = account.id WHERE acctid IS NULL');

            return $id;
        });

        return $this->findById($id);
    }

    /**
     * Until 2026-12-05 the website cut the game account's password at 16 letters where the server cuts at 16 bytes, so
     * a password with an umlaut or another non-ASCII letter near its start got a verifier the server does not compute.
     * Called after a sign-in that proved the password: a verifier that is exactly that old form is replaced by the
     * right one. Anything else (the server's own, an administrator's) is left alone.
     */
    public function repairGameVerifier(int $id, string $password): bool
    {
        $right = substr($password, 0, self::GAME_PASSWORD_LENGTH);
        $old = mb_substr($password, 0, self::GAME_PASSWORD_LENGTH);
        if ($right === $old) {
            return false;
        }
        $changed = false;
        foreach ($this->db->table('account')->where('battlenet_account', $id)->get(['id', 'username', 'salt', 'verifier']) as $row) {
            if (hash_equals(Srp6::game($row->username, $old, $row->salt), (string) $row->verifier)) {
                $this->db->table('account')->where('id', $row->id)->update(['verifier' => Srp6::game($row->username, $right, $row->salt)]);
                $changed = true;
            }
        }
        return $changed;
    }

    public function verify(string $email, string $password): bool
    {
        $row = $this->db->table('battlenet_accounts')->where('email', Srp6::upper(trim($email)))->first(['email', 'srp_version', 'salt', 'verifier']);
        if (! $row || $row->salt === null || $row->verifier === null) {
            return false;
        }
        $expected = (int) $row->srp_version === 1
            ? Srp6::bnetV1($row->email, $password, $row->salt)
            : Srp6::bnetV2($row->email, $password, $row->salt);

        return Srp6::same($expected, $row->verifier);
    }

    public function setPassword(int $id, string $password): void
    {
        $row = $this->db->table('battlenet_accounts')->where('id', $id)->first(['email']);
        if (! $row) {
            throw new RuntimeException(__('The game account no longer exists.'));
        }
        $this->db->transaction(function () use ($id, $row, $password) {
            $salt = Srp6::salt();
            $this->db->table('battlenet_accounts')->where('id', $id)
                ->update(['srp_version' => 2, 'salt' => $salt, 'verifier' => Srp6::bnetV2($row->email, $password, $salt)]);
            foreach ($this->db->table('account')->where('battlenet_account', $id)->get(['id', 'username']) as $game) {
                $gameSalt = Srp6::salt();
                $this->db->table('account')->where('id', $game->id)->update([
                    'salt' => $gameSalt,
                    'verifier' => Srp6::game($game->username, substr($password, 0, self::GAME_PASSWORD_LENGTH), $gameSalt),
                    'session_key_auth' => null, 'session_key_bnet' => null,
                ]);
            }
        });
    }
}
