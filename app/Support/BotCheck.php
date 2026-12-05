<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Keeps programs out of the form that creates accounts, with nothing from an outside service (no captcha, so no
 * visitor's browser talks to anyone else):
 *   - a field people never see and so never fill in; programs that fill in every field do;
 *   - the time the form was opened, sealed, good for one sending: a form sent within three seconds, with no time, or
 *     a second time, was not typed by a person;
 *   - a number of new accounts per address a day (Admin -> Site -> Search engines and bots; 0 = no limit).
 * A form includes it with @include('partials.bot-check'); its controller asks problem() before anything else.
 */
class BotCheck
{
    public const TRAP = 'website';

    public const OPENED = 'opened';

    public const FASTEST = 3;          // seconds

    public const SLOWEST = 7200;

    /** The sealed time for a form's hidden field. */
    public static function opened(?int $at = null): string
    {
        return Crypt::encryptString(($at ?? time()).'|'.bin2hex(random_bytes(8)));
    }

    /** What to tell the sender when the form does not look typed by a person; null when it does. */
    public static function problem(Request $request): ?string
    {
        if (filled($request->input(self::TRAP))) {
            return __('The form could not be sent. Please try again.');
        }
        try {
            [$at, $once] = array_pad(explode('|', Crypt::decryptString((string) $request->input(self::OPENED)), 2), 2, '');
            $age = time() - (int) $at;
        } catch (Throwable) {
            return __('The form could not be sent. Please load the page again and try once more.');
        }
        if ($age < self::FASTEST) {
            return __('That was very fast. Please wait a moment and send the form again.');
        }
        if ($age > self::SLOWEST) {
            return __('The form was open for a long time. Please send it again.');
        }
        // Each opened form counts once: a program cannot open the page one time and send the form a hundred times
        if ($once === '' || ! Cache::add('bot-form:'.$once, 1, self::SLOWEST)) {
            return __('The form could not be sent. Please load the page again and try once more.');
        }
        return null;
    }

    private static function key(Request $request): string
    {
        return 'new-accounts:'.$request->ip();
    }

    public static function limit(): int
    {
        return max(0, (int) Settings::get('bots.accounts_per_day'));
    }

    /** Whether this address has made its accounts for today. */
    public static function dayIsFull(Request $request): bool
    {
        return self::limit() > 0 && RateLimiter::tooManyAttempts(self::key($request), self::limit());
    }

    public static function count(Request $request): void
    {
        RateLimiter::hit(self::key($request), 86400);
    }
}
