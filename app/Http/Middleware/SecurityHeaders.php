<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * What every answer tells the browser: do not guess file types, do not let other sites frame these pages, say little
 * about where a visitor came from, use https from now on (when the page came over https), and on the site's own pages
 * run scripts from this site only.
 *
 * The admin panel (Filament, Livewire, Alpine) builds its pages with inline scripts and evaluated expressions, which
 * a strict script rule would stop: it gets every header but that rule. Themes may style inline; no theme or module
 * may bring an inline script or load one from elsewhere (docs/themes.md).
 */
class SecurityHeaders
{
    public const SITE = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; media-src 'self'; "
        ."font-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self' https:; frame-ancestors 'self'";

    public const PANEL = "object-src 'none'; base-uri 'self'; frame-ancestors 'self'";

    public function handle(Request $request, Closure $next)
    {
        // A request under an address the site does not know gets its links written with the owner's saved one
        // (App\Support\SiteUrl); under a known address, links are the request's own
        $unknown = \App\Support\SiteUrl::saved() !== null && ! \App\Support\SiteUrl::isCurrent($request);
        \Illuminate\Support\Facades\URL::forceRootUrl($unknown ? \App\Support\SiteUrl::saved() : null);
        \Illuminate\Support\Facades\URL::forceScheme($unknown ? (string) parse_url(\App\Support\SiteUrl::saved(), PHP_URL_SCHEME) : null);

        $response = $next($request);

        if (\App\Support\SiteUrl::proxyProblem($request) && rescue(fn () => \Illuminate\Support\Facades\Cache::add('proxy-seen:'.$request->server('REMOTE_ADDR'), 1, 86400), false, false)) {
            \App\Support\Audit::log('Forwarded headers from an address that is not a trusted proxy were ignored', ['from' => $request->server('REMOTE_ADDR'), 'asked for' => $request->getHost(), 'forwarded for' => (string) $request->server('HTTP_X_FORWARDED_FOR'), 'proto' => (string) $request->server('HTTP_X_FORWARDED_PROTO'), 'chain' => implode(',', array_filter(['cf' => $request->server('HTTP_CF_CONNECTING_IP') ? 'cloudflare' : null, 'real' => $request->server('HTTP_X_REAL_IP') ? 'x-real-ip' : null]))]);
        }
        $headers = $response->headers;

        // PHP's own "X-Powered-By: PHP/8.x" tells a visitor which version to look up weaknesses for
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        if ($request->isSecure()) {
            $headers->set('Cross-Origin-Opener-Policy', 'same-origin');   // browsers take it over https only
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $request->is('admin', 'admin/*', 'livewire*', 'filament/*') ? self::PANEL : self::SITE);
        }

        return $response;
    }
}
