<?php

namespace App\Game;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * A player has one sign-in for the website and the game: the same e-mail address and password. This keeps the two
 * in step: registering makes both accounts, a password change reaches both, and a player who already had a game
 * account before the website existed signs in with it and gets their website account on the spot.
 */
class PlayerAccounts
{
    public function __construct(private GameManager $game) {}

    /** The longest password the game server takes (128 when it cannot be asked). */
    public function maxPasswordLength(): int
    {
        try {
            return $this->game->driver()->accounts()->maxPasswordLength();
        } catch (Throwable) {
            return 128;
        }
    }

    public function register(string $name, string $email, string $password): User
    {
        $accounts = $this->game->driver()->accounts();
        try {
            $existing = $accounts->find($email);
        } catch (Throwable $e) {
            report($e);
            throw new RuntimeException(__('The game server\'s database does not answer, so no account can be made right now. Please try again later.'));
        }
        if ($existing) {
            throw new RuntimeException(__('There already is a game account with this e-mail address. Sign in with it instead.'));
        }

        $account = $accounts->create($email, $password);
        return User::create(['name' => $name, 'email' => strtolower($email), 'password' => $password, 'game_account_id' => $account->id]);
    }

    /** Signs the visitor in. True when the address and password are right. */
    public function signIn(string $email, string $password, bool $remember = false): bool
    {
        $email = strtolower(trim($email));
        if (User::where('email', $email)->exists()) {
            if (! Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
                return false;
            }
            $this->repair(Auth::user()->game_account_id, $password);
            return true;
        }

        // No website account yet: a game account from before the website?
        try {
            $accounts = $this->game->driver()->accounts();
            $account = $accounts->find($email);
            if (! $account || ! $accounts->verify($email, $password)) {
                return false;
            }
        } catch (Throwable $e) {
            report($e);
            return false;
        }

        $user = User::create(['name' => $this->freeName($email), 'email' => $email, 'password' => $password, 'game_account_id' => $account->id]);
        Auth::login($user, $remember);
        $this->repair($account->id, $password);
        return true;
    }

    /** A driver may have something to put right once it sees a proven password (ArgusAccounts::repairGameVerifier). */
    private function repair(?int $gameAccount, string $password): void
    {
        try {
            $accounts = $this->game->driver()->accounts();
            if ($gameAccount && method_exists($accounts, 'repairGameVerifier') && $accounts->repairGameVerifier($gameAccount, $password)) {
                \App\Support\Audit::log('Game verifier put right at sign-in', ['game account' => $gameAccount]);
            }
        } catch (Throwable $e) {
            report($e);   // signing in never fails over this
        }
    }

    /** A new password, for the website and the game. */
    public function changePassword(User $user, string $password): void
    {
        if ($user->game_account_id) {
            try {
                $this->game->driver()->accounts()->setPassword($user->game_account_id, $password);
            } catch (RuntimeException $e) {
                throw $e;
            } catch (Throwable $e) {
                report($e);
                throw new RuntimeException(__('The game server\'s database does not answer, so the password was not changed. Please try again later.'));
            }
        }
        $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
    }

    /** A site name for someone who only had a game account: the part before the @, made free. */
    private function freeName(string $email): string
    {
        $base = substr(preg_replace('/[^A-Za-z0-9_]/', '', Str::before($email, '@')) ?: 'Player', 0, 24);
        $name = $base;
        for ($n = 2; User::where('name', $name)->exists(); $n++) {
            $name = $base.$n;
        }
        return $name;
    }
}
