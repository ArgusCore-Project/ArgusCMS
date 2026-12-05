<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/**
 * What a new password must be, in one place (registering, a new password, the link from the mail, the owner at setup):
 * eight characters or more with a letter and a digit, and no control characters (the game's hash treats a NUL byte at
 * the end as nothing, so "secret" and "secret\0" would be one password). Passwords people already have keep working.
 */
class PasswordPolicy
{
    public static function rules(int $max = 128): array
    {
        return ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers(), 'max:'.$max, 'not_regex:/[\x00-\x1F\x7F]/'];
    }
}
