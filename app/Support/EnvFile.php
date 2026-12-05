<?php

namespace App\Support;

/** Writes values into .env (made from .env.example when it is missing) and into the running configuration's source. */
class EnvFile
{
    public static function path(): string
    {
        return base_path('.env');
    }

    public static function set(array $values): void
    {
        $path = self::path();
        if (! is_file($path)) {
            copy(base_path('.env.example'), $path);
        }
        $text = (string) file_get_contents($path);
        foreach ($values as $key => $value) {
            $value = (string) $value;
            $line = $key.'='.(preg_match('/[\s#"\'$\\\\]/', $value) ? '"'.addcslashes($value, '"\\$').'"' : $value);
            $text = preg_match('/^'.preg_quote($key, '/').'=.*$/m', $text)
                ? preg_replace('/^'.preg_quote($key, '/').'=.*$/m', str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $text, 1)
                : rtrim($text, "\n")."\n".$line."\n";
        }
        file_put_contents($path, $text, LOCK_EX);
        // It holds the key and the database passwords: other users of the machine do not read it
        if (((int) @fileperms($path)) & 0007) {
            @chmod($path, ((int) fileperms($path) & 0770) ?: 0600);
        }
    }
}
