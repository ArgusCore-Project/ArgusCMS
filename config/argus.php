<?php

return [
    // Where the two state files live that are needed before any database is (tests point them elsewhere)
    'install_marker' => env('ARGUS_INSTALL_MARKER'),
    'modules_state'  => env('ARGUS_MODULES_STATE'),

    // Behind a reverse proxy (nginx, Caddy, Cloudflare...): its address or addresses, with commas, so the site reads the
    // visitor's real address and "https" from the proxy's headers. "*" trusts whatever connects: only when nothing
    // but the proxy can reach the site. Empty: forwarded headers are ignored.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // The names the site answers to, with commas ("play.example,www.play.example"). Empty: any name is answered, and
    // links in e-mails use the saved address (App\Support\SiteUrl). Requests under another name get "400 Bad Request".
    'trusted_hosts' => env('TRUSTED_HOSTS'),
];
