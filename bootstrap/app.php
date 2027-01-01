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
        $middleware->validateCsrfTokens(except: ['payments/mpesa/callback/*', 'payments/pesapal/ipn/*']);

        // Audit trail: who opened a patient's record, and when.
        $middleware->appendToGroup('web', \App\Http\Middleware\AuditRecordAccess::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\KeepEmbedMode::class);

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
        // A form left open too long (expired session / CSRF token): go back with a friendly message instead of "419 Page Expired".
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }
            $message = 'Your session expired because the page was open for a while. Please try again.';

            return $request->routeIs('login.attempt', 'logout')
                ? redirect()->route('login')->withInput($request->except('password', '_token'))->with('status', $message)
                : back()->withInput($request->except('password', 'password_confirmation', '_token'))->with('error', $message);
        });
    })->create();
