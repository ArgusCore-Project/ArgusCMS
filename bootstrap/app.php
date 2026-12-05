<?php

use App\Http\Middleware\RequireInstall;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        // Signed in with a password that has since been changed: signed out (the other devices after a new password)
        $middleware->web(append: [RequireInstall::class, SetLocale::class, \Illuminate\Session\Middleware\AuthenticateSession::class]);
        // TRUSTED_HOSTS in .env (config/argus.php); empty = no restriction. TRUSTED_PROXIES is applied in AppServiceProvider.
        $middleware->trustHosts(at: fn () => \App\Support\SiteUrl::trustedHostPatterns(), subdomains: false);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
