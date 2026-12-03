<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /** Wrong passwords allowed per minute for one account from one connection. */
    private const MAX_ATTEMPTS = 5;

    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // The login form posts "email"; "login" (email or phone) is also accepted. Errors go back to the field that was used.
        $field = $request->has('login') ? 'login' : 'email';
        if ($field === 'email') {
            $request->merge(['login' => $request->input('email')]);
        }

        $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Enter your email address.',
            'password.required' => 'Enter your password.',
        ]);

        $key = 'login:'.Str::lower(trim($request->input('login'))).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                $field => 'Too many attempts. Please wait '.RateLimiter::availableIn($key).' seconds and try again, or reset your password.',
            ]);
        }

        $user = $this->findUser(trim($request->input('login')));

        if (! $user || ! Auth::attempt(['email' => $user->email, 'password' => $request->input('password')], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            $left = self::MAX_ATTEMPTS - RateLimiter::attempts($key);

            throw ValidationException::withMessages([
                $field => 'These details do not match our records.'.($left > 0 && $left <= 2 ? " {$left} ".Str::plural('try', $left).' left before a short pause.' : ''),
            ]);
        }

        RateLimiter::clear($key);
        $user = $request->user();

        if (! $user->isActive()) {
            Auth::logout();

            throw ValidationException::withMessages([
                $field => $user->status === 'pending'
                    ? (EmailVerification::pending($user)
                        ? 'Please confirm your email first using the link we sent you (you can request a new one below). After that, the clinic will review and approve your account.'
                        : 'Thanks for registering. Your account is awaiting approval by the clinic – we will let you know once it is active.')
                    : 'Your account has been suspended. Please contact the clinic.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute()))
            ->with('status', 'Welcome back, '.Str::of($user->display_name ?? $user->name)->before(' ')->value().'.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** Email address, or a Kenyan phone number in any common format (07…, 01…, 2547…, +254 7…). */
    private function findUser(string $login): ?User
    {
        if (str_contains($login, '@')) {
            return User::where('email', Str::lower($login))->first() ?? User::where('email', $login)->first();
        }

        $digits = preg_replace('/\D+/', '', $login);
        if (strlen($digits) < 9) {
            return null;
        }
        $local = substr($digits, -9); // 7XXXXXXXX / 1XXXXXXXX
        $variants = ['0'.$local, '254'.$local, '+254'.$local, $local];

        $matches = User::where(function ($q) use ($variants, $local) {
            $q->whereIn('phone', $variants)
                ->orWhereRaw("REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE ?", ['%'.$local]);
        })->limit(2)->get();

        // A phone number shared by two accounts can't identify one person – ask for the email instead.
        return $matches->count() === 1 ? $matches->first() : null;
    }
}
