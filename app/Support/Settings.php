<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The site's settings: one row per key in `settings`, read once per request. Before the setup wizard has made the
 * table, every key answers its default. A value kept with setSecret() is stored encrypted (database passwords).
 */
class Settings
{
    /** What a key answers when nothing is saved. Modules add theirs with defaults(). */
    private static array $defaults = [
        'site.name'          => 'ArgusCMS',
        'site.tagline'       => 'A Legion server',
        'site.theme'         => 'argus',
        'site.locale'        => 'en',
        'site.registration'  => true,
        'site.comments'      => true,
        'site.confirm_email' => false,              // a new account is made only after its e-mail address is confirmed
        'seo.index'          => true,               // search engines may show the site
        'seo.index_armory'   => true,               // ... and the armory's character pages
        'seo.ai_crawlers'    => false,              // crawlers that collect text for AI models are kept out (robots.txt)
        'seo.description'    => '',                 // empty: the line under the name
        'seo.image'          => '',                 // the picture of a link preview; empty: the theme's assets/social.jpg
        'seo.google'         => '',                 // the codes Google Search Console and Bing Webmaster Tools give
        'seo.bing'           => '',
        'bots.accounts_per_day' => 3,               // new accounts per address a day; 0 = no limit
        'site.url'           => '',                 // the site's address for links that leave it (App\Support\SiteUrl); empty: the one it was set up under
        'site.realmlist'     => '',
        'site.discord'       => '',
        'mail'               => [],                 // host, port, username, from, name; the password is the secret mail.password
        'game.driver'        => 'arguscore',
        'game.auth'          => [],
    ];

    private static ?array $loaded = null;

    /** The setup wizard's last step reads what it has just saved, before the site counts as set up. */
    private static bool $tableReady = false;

    public static function tableReady(): void
    {
        self::$tableReady = true;
        self::$loaded = null;
    }

    public static function defaults(array $values): void
    {
        self::$defaults = $values + self::$defaults;
    }

    public static function all(): array
    {
        if (self::$loaded === null) {
            self::$loaded = [];
            if (Install::done() || self::$tableReady) {
                try {
                    foreach (DB::table('settings')->get() as $row) {
                        self::$loaded[$row->key] = json_decode($row->value, true);
                    }
                } catch (Throwable) {
                    self::$loaded = [];
                }
            }
        }
        return self::$loaded + self::$defaults;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(string|array $key, mixed $value = null): void
    {
        foreach (is_array($key) ? $key : [$key => $value] as $name => $val) {
            DB::table('settings')->updateOrInsert(['key' => $name], ['value' => json_encode($val)]);
        }
        self::$loaded = null;
    }

    public static function setSecret(string $key, ?string $value): void
    {
        self::set($key, $value === null || $value === '' ? null : Crypt::encryptString($value));
    }

    public static function secret(string $key): ?string
    {
        $value = self::get($key);
        try {
            return is_string($value) && $value !== '' ? Crypt::decryptString($value) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Values for this request only: the setup wizard tries what was typed before anything is saved. */
    public static function preview(array $values): void
    {
        self::all();
        self::$loaded = $values + self::$loaded;
    }

    public static function forget(): void
    {
        self::$loaded = null;
    }
}
