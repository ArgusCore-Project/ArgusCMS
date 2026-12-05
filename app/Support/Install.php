<?php

namespace App\Support;

/** Whether the setup wizard has finished. A file, so it is known before any database exists. */
class Install
{
    public static function marker(): string
    {
        return config('argus.install_marker') ?: storage_path('app/installed');
    }

    public static function done(): bool
    {
        return is_file(self::marker());
    }

    public static function codeFile(): string
    {
        return dirname(self::marker()).'/setup-code.txt';
    }

    /**
     * The setup code: made when the wizard is first opened, kept in storage/app/setup-code.txt. Whoever sets the site
     * up reads it there (they have the server); a stranger who finds the address first cannot go on without it.
     */
    public static function code(): string
    {
        $file = self::codeFile();
        $code = is_file($file) ? trim((string) file_get_contents($file)) : '';
        if (strlen($code) < 12) {
            $code = strtoupper(bin2hex(random_bytes(8)));
            @mkdir(dirname($file), 0770, true);
            file_put_contents($file, $code."\n", LOCK_EX);
            @chmod($file, 0600);
        }
        return $code;
    }

    public static function finish(): void
    {
        @unlink(self::codeFile());
        file_put_contents(self::marker(), now()->toIso8601String());
    }
}
