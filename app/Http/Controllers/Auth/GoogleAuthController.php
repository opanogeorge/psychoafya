<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Sign in with Google (OAuth 2.0 / OpenID Connect), without extra packages.
 * Existing accounts are matched by Google ID, then by verified email.
 * New patients confirm their phone and the privacy notice before the account is created.
 */
class GoogleAuthController extends Controller
{
    public static function enabled(): bool
    {
        return (bool) config('psychoafia.google.enabled') && filled(config('psychoafia.google.client_id')) && filled(config('psychoafia.google.client_secret'));
    }

    private function callbackUrl(): string
    {
        return route('auth.google.callback');
    }

    public function redirect(Request $request)
    {
        abort_unless(self::enabled(), 404);
        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        if ($request->filled('intent')) {
            $request->session()->put('google_oauth_intent', $request->query('intent') === 'register' ? 'register' : 'login');
        }

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('psychoafia.google.client_id'),
            'redirect_uri' => $this->callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]));
    }

    public function callback(Request $request)
    {
        abort_unless(self::enabled(), 404);
        $fail = fn (string $msg) => redirect()->route('login')->withErrors(['email' => $msg]);

        if ($request->filled('error')) {
            return $fail('Google sign-in was cancelled.');
        }
        $expected = $request->session()->pull('google_oauth_state');
        if (! $expected || ! hash_equals($expected, (string) $request->query('state')) || ! $request->filled('code')) {
            return $fail('Google sign-in expired. Please try again.');
        }

        try {
            $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => $request->query('code'),
                'client_id' => config('psychoafia.google.client_id'),
                'client_secret' => config('psychoafia.google.client_secret'),
                'redirect_uri' => $this->callbackUrl(),
                'grant_type' => 'authorization_code',
            ])->throw()->json();
            $profile = Http::withToken($token['access_token'] ?? '')->timeout(15)
                ->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
        } catch (\Throwable $e) {
            Log::warning('Google sign-in failed: '.$e->getMessage());

            return $fail('We couldn’t reach Google just now. Please try again, or sign in with your email and password.');
        }

        $googleId = (string) ($profile['sub'] ?? '');
        $email = Str::lower((string) ($profile['email'] ?? ''));
        if ($googleId === '' || $email === '' || empty($profile['email_verified'])) {
            return $fail('Your Google account has no verified email address.');
        }

        $user = User::where('google_id', $googleId)->first() ?? User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            if (! $user->isPatient() && ! config('psychoafia.google.staff', true)) {
                return $fail('Staff and clinicians must sign in with their email and password.');
            }
            if (! $user->isActive()) {
                return $fail($user->status === 'pending'
                    ? 'Your account is waiting for approval by the clinic.'
                    : 'This account has been suspended. Please contact the clinic.');
            }
            $user->forceFill(array_filter([
                'google_id' => $user->google_id ?: $googleId,
                'email_verified_at' => $user->email_verified_at ?: now(),   // Google has verified this email
            ]))->save();

            return $this->signIn($request, $user);
        }

        // New person: only patients can sign up, and only if allowed.
        if (! config('psychoafia.google.allow_signup', true) || ! config('psychoafia.registration.patients_open')) {
            return $fail('There is no account for '.$email.'. Please contact the clinic, or create an account first.');
        }
        $request->session()->put('google_signup', [
            'google_id' => $googleId,
            'email' => $email,
            'name' => trim((string) ($profile['name'] ?? '')) ?: Str::before($email, '@'),
            'at' => time(),
        ]);

        return redirect()->route('auth.google.finish');
    }

    /** New patients: confirm name, phone, date of birth and the privacy notice. */
    public function finish(Request $request)
    {
        $g = $this->pending($request);
        if (! $g) {
            return redirect()->route('login')->withErrors(['email' => 'Please start again with “Continue with Google”.']);
        }

        return view('auth.google-finish', ['g' => $g, 'genders' => PatientProfile::GENDERS]);
    }

    public function store(Request $request)
    {
        $g = $this->pending($request);
        if (! $g) {
            return redirect()->route('login')->withErrors(['email' => 'Please start again with “Continue with Google”.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'gender' => ['nullable', Rule::in(PatientProfile::GENDERS)],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Please enter a valid phone number, e.g. 0712 345 678.',
            'consent.accepted' => 'Please agree to the privacy notice to create an account.',
        ]);

        if (User::where('google_id', $g['google_id'])->orWhereRaw('LOWER(email) = ?', [$g['email']])->exists()) {
            $request->session()->forget('google_signup');

            return redirect()->route('login')->withErrors(['email' => 'An account with this email already exists – please sign in.']);
        }

        $user = DB::transaction(function () use ($data, $g) {
            $user = new User(['name' => $data['name'], 'email' => $g['email'], 'phone' => $data['phone'], 'password' => Str::random(40)]);
            $user->role = 'patient';
            $user->status = 'active';
            $user->google_id = $g['google_id'];
            $user->email_verified_at = now();
            $user->save();
            $user->patientProfile()->create(['date_of_birth' => $data['date_of_birth'], 'gender' => $data['gender'] ?? null]);

            return $user;
        });
        $request->session()->forget('google_signup');

        return $this->signIn($request, $user, 'Welcome to '.config('psychoafia.name').'! Your account is ready.');
    }

    private function pending(Request $request): ?array
    {
        $g = $request->session()->get('google_signup');

        return $g && time() - $g['at'] < 1800 ? $g : null;
    }

    private function signIn(Request $request, User $user, ?string $message = null)
    {
        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->forget(['google_oauth_intent']);

        return redirect()->intended(route($user->dashboardRoute()))
            ->with('status', $message ?? 'Welcome back, '.Str::of($user->display_name ?? $user->name)->before(' ')->value().'.');
    }
}
