<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    /** "Check your email" page. Works for logged-in users and for people who can't log in yet. */
    public function notice(Request $request)
    {
        $user = $request->user();

        if ($user && ! EmailVerification::pending($user)) {
            return redirect()->route($user->dashboardRoute());
        }

        return view('auth.verify-email', ['user' => $user]);
    }

    /** The link in the email. Signed + expiring, so no login is needed. */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()->route('verification.notice')
                ->withErrors(['email' => 'This activation link is not valid. Please request a new one.']);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
            event(new Verified($user));
        }

        $message = $user->isDoctor() && $user->status === 'pending'
            ? 'Thank you – your email is confirmed. The clinic will now review your details and activate your account.'
            : 'Your email is confirmed and your account is active. Welcome!';

        if ($request->user()?->is($user)) {
            return redirect()->route($user->dashboardRoute())->with('status', $message);
        }

        return redirect()->route('login')->with('status', $message.($user->isActive() ? ' You can now log in.' : ''));
    }

    /** Resend while logged in. */
    public function resend(Request $request)
    {
        $user = $request->user();

        if (! EmailVerification::pending($user)) {
            return redirect()->route($user->dashboardRoute());
        }

        EmailVerification::send($user);

        return back()->with('status', "We’ve sent a new activation link to {$user->email}.");
    }

    /** Resend for someone who can't log in yet (e.g. clinician awaiting approval). */
    public function resendByEmail(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $data['email'])->first();

        if ($user && EmailVerification::pending($user)) {
            EmailVerification::send($user);
        }

        // Same answer either way, so nobody can test which emails have accounts.
        return back()->with('status', 'If that email has an account waiting for activation, we’ve sent a new link. Check your inbox and spam folder.');
    }
}
