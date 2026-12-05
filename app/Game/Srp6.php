<?php

namespace App\Game;

/**
 * The password verifiers TrinityCore-family servers keep instead of a password (SRP6). Three kinds:
 *   game()    the game account: SHA-1, 256-bit group, g = 7 (TrinityCore, AzerothCore, ArgusCore `account`)
 *   bnetV1()  the Battle.net account, version 1: SHA-256, 1024-bit group, password in upper case
 *   bnetV2()  the Battle.net account, version 2: PBKDF2-SHA-512 with 15000 rounds, 2048-bit group
 * Each returns the bytes exactly as the server writes them (little-endian). Works with GMP, else BCMath.
 */
class Srp6
{
    private const GAME_N = '894B645E89E1535BBDAD5B8B290650530801B18EBFBF5E8FAB3C82872A3E9BB7';

    private const BNET_V1_N = '86A7F6DEEB306CE519770FE37D556F29944132554DED0BD68205E27F3231FEF5A10108238A3150C59CAF7B0B6478691C13A6ACF5E1B5ADAFD4A943D4A21A142B800E8A55F8BFBAC700EB77A7235EE5A609E350EA9FC19F10D921C2FA832E4461B7125D38D254A0BE873DFC27858ACB3F8B9F258461E4373BC3A6C2A9634324AB';

    private const BNET_V2_N = 'AC6BDB41324A9A9BF166DE5E1389582FAF72B6651987EE07FC3192943DB56050A37329CBB4A099ED8193E0757767A13DD52312AB4B03310DCD7F48A9DA04FD50E8083969EDB767B0CF6095179A163AB3661A05FBD5FAAAE82918A9962F0B93B855F97993EC975EEAA80D740ADBF4FF747359D041D5C33EA71D281E446B14773BCA97B43A23FB801676BD207A436C6481F1D2B9078717461A5B9D32E688F87748544523B524B0D57D5EA77A2775D2ECFA032CFBDBF52FB3786160279004E57AE6AF874E7303CE53299CCC041C7BC308D82A5698F3A8D0C38271AE35F8E9DBFBB694B5C803D89F7AE435DE236D525F54759B65E372FCD68EF20FA7111F9E4AFF73';

    public static function salt(): string
    {
        return random_bytes(32);
    }

    /** Upper case for Latin letters only, as the servers do it (other scripts stay as typed). */
    public static function upper(string $text): string
    {
        return strtr($text, 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ');
    }

    /** The game account's verifier: 32 bytes. */
    public static function game(string $username, string $password, string $salt): string
    {
        $x = sha1($salt.sha1(self::upper($username).':'.self::upper($password), true), true);
        $v = self::powMod('7', self::fromBytes($x, littleEndian: true), self::fromHex(self::GAME_N));
        return self::toBytes($v, 32);
    }

    /** What a Battle.net account's verifier uses as its user name: the SHA-256 of the e-mail address, in hex capitals. */
    public static function bnetUsername(string $email): string
    {
        return strtoupper(hash('sha256', self::upper($email)));
    }

    public static function bnetV1(string $email, string $password, string $salt): string
    {
        $x = hash('sha256', $salt.hash('sha256', self::bnetUsername($email).':'.self::upper($password), true), true);
        return self::toBytes(self::powMod('2', self::fromBytes($x, littleEndian: true), self::fromHex(self::BNET_V1_N)));
    }

    public static function bnetV2(string $email, string $password, string $salt): string
    {
        $bytes = hash_pbkdf2('sha512', self::bnetUsername($email).':'.$password, $salt, 15000, 64, true);
        $n = self::fromHex(self::BNET_V2_N);
        $x = self::fromBytes($bytes, littleEndian: false);
        if (ord($bytes[0]) & 0x80) {
            $x = self::sub($x, self::fromHex('1'.str_repeat('0', 128)));   // read as a signed number, as the client does
        }
        $x = self::mod($x, self::sub($n, '1'));
        return self::toBytes(self::powMod('2', $x, $n));
    }

    /** Whether two verifiers are the same number (one may carry trailing zero bytes). */
    public static function same(string $a, string $b): bool
    {
        return hash_equals(rtrim($a, "\0"), rtrim($b, "\0"));
    }

    // -- Whole-number arithmetic on decimal strings, with whichever extension the server has -----------------------

    private static function gmp(): bool
    {
        return extension_loaded('gmp');
    }

    private static function fromHex(string $hex): string
    {
        if (self::gmp()) {
            return gmp_strval(gmp_init($hex, 16));
        }
        $n = '0';
        foreach (str_split(strtolower($hex)) as $digit) {
            $n = bcadd(bcmul($n, '16'), (string) hexdec($digit));
        }
        return $n;
    }

    private static function fromBytes(string $bytes, bool $littleEndian): string
    {
        return self::fromHex(bin2hex($littleEndian ? strrev($bytes) : $bytes));
    }

    /** Little-endian bytes, at least $min long. */
    private static function toBytes(string $n, int $min = 0): string
    {
        if (self::gmp()) {
            $hex = gmp_strval(gmp_init($n, 10), 16);
        } else {
            $hex = '';
            while (bccomp($n, '0') > 0) {
                $hex = dechex((int) bcmod($n, '16')).$hex;
                $n = bcdiv($n, '16', 0);
            }
        }
        $hex = strlen($hex) % 2 ? '0'.$hex : $hex;
        return str_pad(strrev((string) hex2bin($hex === '' ? '00' : $hex)), $min, "\0");
    }

    private static function powMod(string $base, string $exponent, string $modulus): string
    {
        return self::gmp() ? gmp_strval(gmp_powm($base, $exponent, $modulus)) : bcpowmod($base, $exponent, $modulus, 0);
    }

    private static function sub(string $a, string $b): string
    {
        return self::gmp() ? gmp_strval(gmp_sub($a, $b)) : bcsub($a, $b, 0);
    }

    /** Never negative, like OpenSSL's BN_nnmod. */
    private static function mod(string $a, string $m): string
    {
        if (self::gmp()) {
            return gmp_strval(gmp_mod($a, $m));
        }
        $r = bcmod($a, $m);
        return bccomp($r, '0') < 0 ? bcadd($r, $m) : $r;
    }
}
