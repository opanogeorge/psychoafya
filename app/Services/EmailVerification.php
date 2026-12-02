<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Account activation by email (Admin → Settings → Booking & accounts).
 * Links are signed and expire, and they work even if the person isn't logged in,
 * so they can open them on a different phone or computer.
 */
class EmailVerification
{
    /** Does this user's account type need email activation right now? */
    public static function required(User $user): bool
    {
        return match ($user->role) {
            'patient' => (bool) config('psychoafia.registration.verify_patients'),
            'doctor' => (bool) config('psychoafia.registration.verify_doctors'),
            default => false, // staff and admins are created by an administrator
        };
    }

    public static function pending(User $user): bool
    {
        return self::required($user) && $user->email_verified_at === null;
    }

    public static function url(User $user): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(self::hours()),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );
    }

    public static function send(User $user): bool
    {
        $template = config('psychoafia.notify.verify');
        $vars = [
            'name' => \Illuminate\Support\Str::before(trim($user->name), ' ') ?: $user->name,
            'link' => $url = self::url($user),
            'hours' => self::hours(),
            'clinic' => config('psychoafia.name'),
            'phone' => config('psychoafia.contact.phone'),
        ];

        return Notifier::email(
            $user->email,
            Notifier::render($template['email_subject'], $vars),
            Notifier::render($template['email_body'], $vars),
            'verify',
            actionUrl: $url,
            actionText: 'Activate my account',
        );
    }

    public static function hours(): int
    {
        return max(1, (int) config('psychoafia.registration.verify_expiry_hours', 48));
    }
}
