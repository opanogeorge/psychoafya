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
        // Safaricom posts payment results here without a CSRF token.
        $middleware->validateCsrfTokens(except: ['payments/mpesa/callback/*']);

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'licensed' => \App\Http\Middleware\EnsureDoctorLicensed::class,
        ]);

        // Guests hitting a protected page go to the login page,
        // logged-in users hitting /login or /register go to their dashboard.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
