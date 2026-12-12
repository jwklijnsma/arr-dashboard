<?php

use App\Http\Middleware\EnsureSetupDone;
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
        // Behind Traefik (or any reverse proxy): trust its X-Forwarded-* headers.
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [SetLocale::class, EnsureSetupDone::class]);
        // No accounts and no single sign-on yet: guests go to the first-run setup instead.
        $middleware->redirectGuestsTo(fn () => EnsureSetupDone::needed() ? route('setup') : route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
