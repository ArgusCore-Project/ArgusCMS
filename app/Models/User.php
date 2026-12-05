<?php

namespace App\Models;

use App\Game\Data\GameAccount;
use App\Game\GameManager;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Throwable;

/** An account on the website. It carries the id of the player's account on the game server (game_account_id). */
class User extends Authenticatable implements FilamentUser, HasAvatar
{
    use HasFactory, Notifiable;

    public const PLAYER = 0;

    public const MODERATOR = 1;

    public const ADMIN = 2;

    public const OWNER = 3;

    public const RANKS = [self::PLAYER => 'Player', self::MODERATOR => 'Moderator', self::ADMIN => 'Administrator', self::OWNER => 'Owner'];

    protected $fillable = ['name', 'email', 'password', 'game_account_id', 'rank', 'banned_until', 'banned_reason', 'last_seen_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'password' => 'hashed', 'banned_until' => 'datetime', 'last_seen_at' => 'datetime',
            'rank' => 'integer', 'game_account_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Whatever a form or a request sends, while somebody is signed in:
        //   - a rank is given by an owner only, and nobody changes their own;
        //   - the name, address and mute of someone of the same or a higher rank are an owner's to change.
        static::updating(function (User $user) {
            $actor = auth()->user();
            if (! $actor instanceof self) {
                return;
            }
            if ($user->isDirty('rank') && (! $actor->isOwner() || $actor->is($user))) {
                $user->rank = $user->getOriginal('rank');
            }
            if (! $actor->isOwner() && ! $actor->is($user) && (int) $user->getOriginal('rank') >= (int) $actor->rank) {
                foreach (['name', 'email', 'banned_until', 'banned_reason', 'game_account_id'] as $field) {
                    if ($user->isDirty($field)) {
                        $user->$field = $user->getOriginal($field);
                    }
                }
            }
        });
        static::updated(function (User $user) {
            if ($user->wasChanged('rank')) {
                \App\Support\Audit::log('Rank changed', ['account' => $user->email, 'from' => self::RANKS[$user->getOriginal('rank')] ?? $user->getOriginal('rank'), 'to' => self::RANKS[$user->rank] ?? $user->rank]);
            }
            if ($user->wasChanged('banned_until')) {
                \App\Support\Audit::log($user->banned_until ? 'Muted on the website' : 'Mute lifted', ['account' => $user->email, 'until' => $user->banned_until?->toIso8601String()]);
            }
        });
    }

    /**
     * The admin panel's picture of a team member: drawn here. Filament's own default asks ui-avatars.com for it,
     * which tells that service every team member's name and when they are in the panel.
     */
    public function getFilamentAvatarUrl(): ?string
    {
        $letter = htmlspecialchars(mb_strtoupper(mb_substr(trim((string) $this->name), 0, 1)) ?: '?', ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#1f2937"/>'
            .'<text x="32" y="42" font-family="sans-serif" font-size="30" font-weight="600" text-anchor="middle" fill="#e5e7eb">'.$letter.'</text></svg>';
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function rankName(): string
    {
        return __(self::RANKS[$this->rank] ?? 'Player');
    }

    /** Moderators and above: may hide comments and posts. */
    public function isStaff(): bool
    {
        return $this->rank >= self::MODERATOR;
    }

    /** Administrators and above: the admin panel. */
    public function isAdmin(): bool
    {
        return $this->rank >= self::ADMIN;
    }

    /** The owner: settings, modules, themes and other people's ranks. */
    public function isOwner(): bool
    {
        return $this->rank >= self::OWNER;
    }

    public function isBanned(): bool
    {
        return $this->banned_until !== null && $this->banned_until->isFuture();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && ! $this->isBanned();
    }

    /** The player's account on the game server; null when there is none or the server's database is away. */
    /** Banned on the game server right now (asked every two minutes at most; false when it cannot be asked). */
    public function gameBanned(): bool
    {
        return $this->game_account_id !== null
            && (bool) \Illuminate\Support\Facades\Cache::remember('game-banned:'.$this->id, 120, fn () => (bool) $this->gameAccount()?->banned);
    }

    /**
     * Why this player may not write, vote or use the shop right now, or null: muted on the website, or banned in the
     * game (a ban there is a ban from the community's places here too; reading and the account page stay open).
     */
    public function writeBlock(): ?string
    {
        if ($this->isBanned()) {
            return __('You cannot write here until :date.', ['date' => $this->banned_until->isoFormat('LL')]);
        }
        if (! $this->isAdmin() && $this->gameBanned()) {
            return __('Your game account is banned, so you cannot write, vote or use the shop here until the ban ends.');
        }
        return null;
    }

    public function gameAccount(): ?GameAccount
    {
        if (! $this->game_account_id) {
            return null;
        }
        try {
            return app(GameManager::class)->driver()->accounts()->findById($this->game_account_id);
        } catch (Throwable) {
            return null;
        }
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}
