<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The address the site is known under. A request can claim any address (its Host header), so whatever leaves the site
 * and is opened later (the link in a "forgot password" mail, a kept sitemap) is never built from the request:
 *   - the address the owner saved (Admin -> Site -> Settings, "The site's address"), else
 *   - the address the site was set up under (APP_URL), unless that is still "localhost".
 * Only when neither is there does the request's own address count.
 */
class SiteUrl
{
    /** What the owner saved, as "https://play.example" (no path); null when nothing valid is saved. */
    public static function saved(): ?string
    {
        return self::clean((string) Settings::get('site.url'));
    }

    public static function clean(string $address): ?string
    {
        $address = rtrim(trim($address), '/');
        return preg_match('#^https?://[A-Za-z0-9.-]+(:\d{1,5})?$#', $address) ? strtolower($address) : null;
    }

    public static function known(): ?string
    {
        if ($saved = self::saved()) {
            return $saved;
        }
        $configured = self::clean((string) config('app.url'));
        $host = $configured ? parse_url($configured, PHP_URL_HOST) : null;
        return $host && ! in_array($host, ['localhost', '127.0.0.1'], true) ? $configured : null;
    }

    /** Every address the site is known under ("name" or "name:port"): the saved one and the one it was set up under. */
    public static function hosts(): array
    {
        $hosts = [];
        foreach ([self::saved(), self::clean((string) config('app.url'))] as $address) {
            if ($address && ! in_array(parse_url($address, PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
                $hosts[] = parse_url($address, PHP_URL_HOST).(($port = parse_url($address, PHP_URL_PORT)) ? ':'.$port : '');
            }
        }
        return array_values(array_unique($hosts));
    }

    public static function root(): string
    {
        return self::known() ?? request()->root();
    }

    /** A full address for a path, on the known address. */
    public static function to(string $path): string
    {
        return self::root().'/'.ltrim($path, '/');
    }

    /**
     * Whether this request came in under one of the known addresses (true when the site knows none yet). A site can
     * have two: the public one the owner saved and the one it was set up under (a LAN address, say). Pages opened
     * under either link to themselves; under any other, links go to the saved address.
     */
    public static function isCurrent(?Request $request = null): bool
    {
        $hosts = self::hosts();
        if (! $hosts) {
            return true;
        }
        $request ??= request();
        $host = strtolower($request->getHost());
        return in_array($host, $hosts, true) || in_array($host.':'.$request->getPort(), $hosts, true);
    }

    /** Whether this request came in under the one address that goes into e-mails and the kept sitemap. */
    public static function isPrimary(?Request $request = null): bool
    {
        $known = self::known();
        if ($known === null) {
            return true;
        }
        $request ??= request();
        $port = parse_url($known, PHP_URL_PORT);
        return strtolower($request->getHost()) === parse_url($known, PHP_URL_HOST)
            && ($port === null || (int) $port === (int) $request->getPort());
    }

    /** Cloudflare's own addresses (cloudflare.com/ips), for a site behind Cloudflare and a proxy of its own. */
    public const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    /**
     * TRUSTED_PROXIES as a list of addresses. The word "cloudflare" stands for Cloudflare's addresses: with
     * "192.0.2.10,cloudflare" the site skips its own proxy and Cloudflare in the forwarded chain and reads the visitor's
     * address. Only what connects from a listed address is believed at all.
     */
    public static function proxies(string $setting): array
    {
        $list = [];
        foreach (array_filter(array_map('trim', explode(',', $setting))) as $entry) {
            array_push($list, ...(strtolower($entry) === 'cloudflare' ? self::CLOUDFLARE : [$entry]));
        }
        return array_values(array_unique($list));
    }

    /** TRUSTED_HOSTS from .env as patterns; empty = every host is answered. */
    public static function trustedHostPatterns(): array
    {
        $hosts = array_filter(array_map('trim', explode(',', (string) config('argus.trusted_hosts'))));
        return array_map(fn (string $host) => '^'.preg_quote(strtolower($host), '/').'$', $hosts);
    }

    /**
     * A reverse proxy the site was not told about: every visitor then seems to come from the proxy's address, so the
     * limits per address (sign-in tries, new accounts, votes) are shared by everybody. A sentence for the owner, or null.
     */
    public static function proxyProblem(?Request $request = null): ?string
    {
        $request ??= request();
        $forwarded = $request->server('HTTP_X_FORWARDED_FOR') ?: $request->server('HTTP_X_REAL_IP') ?: $request->server('HTTP_CF_CONNECTING_IP');
        if (! $forwarded || filled(config('argus.trusted_proxies'))) {
            return null;
        }
        return 'The site is reached through a reverse proxy it has not been told about, so it sees every visitor as '.$request->server('REMOTE_ADDR')
            .': the limits per address (sign-in tries, new accounts a day, votes) are then shared by everyone, and pages are not known to be on https. '
            .'Put the proxy\'s address into .env as TRUSTED_PROXIES='.$request->server('REMOTE_ADDR').' (several with commas).';
    }
}
