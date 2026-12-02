<?php

namespace App\Http\Middleware;

use App\Services\EmailVerification;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:admin') or ->middleware('role:doctor,admin')
 * Also blocks accounts that are pending approval or suspended.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => $user->status === 'pending'
                    ? 'Your account is awaiting approval by the clinic.'
                    : 'Your account has been suspended. Please contact the clinic.',
            ]);
        }

        // Email activation switched on in Settings and this account hasn't clicked the link yet.
        if (EmailVerification::pending($user) && ! $request->routeIs('profile.*')) {
            return redirect()->route('verification.notice');
        }

        if ($roles && ! $user->hasRole(...$roles)) {
            return redirect()->route($user->dashboardRoute());
        }

        return $next($request);
    }
}
