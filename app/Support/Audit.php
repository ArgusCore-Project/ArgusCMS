<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * What the team may need to look up later: who signed in wrongly, who changed a rank, who banned whom, what was
 * typed into the game's console. One line each in storage/logs/security-<day>.log, kept for 90 days. Never a
 * password, a token or a session id.
 */
class Audit
{
    public static function log(string $what, array $context = []): void
    {
        try {
            Log::channel('security')->info($what, $context + array_filter([
                'by' => auth()->user()?->email,
                'ip' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
            ]));
        } catch (Throwable) {
            // a log that cannot be written never stops the site
        }
    }
}
