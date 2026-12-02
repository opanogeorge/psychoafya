<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerification;
use Illuminate\Http\Request;

/** Lets staff resend an activation email or confirm an account by hand (e.g. after a phone call). */
class AccountVerificationController extends Controller
{
    public function markVerified(Request $request, User $user)
    {
        $this->authorizeFor($request, $user);

        $user->forceFill(['email_verified_at' => now()])->save();

        return back()->with('status', "{$user->name}’s email is now marked as confirmed.");
    }

    public function send(Request $request, User $user)
    {
        $this->authorizeFor($request, $user);

        if ($user->email_verified_at) {
            return back()->with('status', "{$user->name} has already confirmed their email.");
        }

        return back()->with('status', EmailVerification::send($user)
            ? "Activation email sent to {$user->email}."
            : 'The email could not be sent. Check Settings → Email and the Notification log.');
    }

    private function authorizeFor(Request $request, User $user): void
    {
        $permission = match ($user->role) {
            'doctor' => 'doctors.manage',
            'patient' => 'patients.manage',
            default => null,
        };

        abort_unless($permission && $request->user()->can($permission), 403);
    }
}
