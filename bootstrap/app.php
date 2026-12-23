<?php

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
        // Vercel terminates TLS and forwards the request over plain HTTP
        // with x-forwarded-proto: https. Without this Laravel believes
        // the request really is HTTP: it writes http:// into every
        // redirect and form action, and will not send a cookie marked
        // secure — so signing in would bounce straight back to login.
        //
        // '*' is safe only because nothing reaches the app except through
        // Vercel's proxy, so a client cannot forge the header.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
