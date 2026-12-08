<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Consent to assessment & treatment, confirmed with a one-time code
 * sent to the patient's phone (SMS) and email.
 *
 * Kept in the session, so it works for guests as well as signed-in patients.
 */
class ConsentOtp
{
    public const TTL_MINUTES = 10;       // a code is valid this long
    public const MAX_ATTEMPTS = 5;       // wrong tries before a new code is needed
    public const RESEND_SECONDS = 60;    // wait between codes
    public const VERIFIED_MINUTES = 60;  // how long a verified consent can be used to submit the booking

    public static function enabled(): bool
    {
        return (bool) config('psychoafia.booking.consent_otp', true);
    }

    /** @return array{ok: bool, message: string, sent_to?: array<int, string>, wait?: int} */
    public static function send(string $phone, ?string $email, string $name): array
    {
        $normalPhone = Sms::normalize($phone);
        $email = $email ? Str::lower(trim($email)) : null;

        $smsOn = Sms::enabled() && $normalPhone;
        if (! $smsOn && ! $email) {
            return ['ok' => false, 'message' => $normalPhone
                ? 'Please enter your email address above. We’ll send the code there.'
                : 'Please enter a valid phone number (and email) above first.'];
        }

        $prev = session('consent_otp');
        if ($prev && ($wait = $prev['sent_at'] + self::RESEND_SECONDS - time()) > 0) {
            return ['ok' => false, 'message' => "Please wait {$wait} seconds before asking for a new code.", 'wait' => $wait];
        }

        $code = (string) random_int(100000, 999999);
        $clinic = config('psychoafia.name');
        $first = Str::of($name)->trim()->explode(' ')->first() ?: 'there';
        $sentTo = [];

        if ($smsOn && Notifier::smsSecret(
            $normalPhone,
            "{$clinic}: your consent code is {$code}. Enter it on the booking form to confirm you consent to assessment and treatment. Valid ".self::TTL_MINUTES." min. Don't share it.",
            "{$clinic}: consent code ••••••. (code hidden)",
            'consent_otp',
        )) {
            $sentTo[] = 'SMS to '.self::maskPhone($normalPhone);
        }

        if ($email && Notifier::emailSecret(
            $email,
            "Your consent code: {$code}",
            "Hello {$first},\n\nYour code to confirm consent to assessment and treatment at {$clinic} is:\n\n{$code}\n\nEnter it on the booking form. It expires in ".self::TTL_MINUTES." minutes.\n\nIf you didn’t request this, you can ignore this email – nothing will be booked.",
            "Consent code •••••• (code hidden)",
            'consent_otp',
        )) {
            $sentTo[] = 'email to '.self::maskEmail($email);
        }

        if (! $sentTo) {
            return ['ok' => false, 'message' => 'We couldn’t send the code just now. Please check your phone number and email, or call us on '.config('psychoafia.contact.phone').'.'];
        }

        session()->forget('consent_otp_verified');
        session(['consent_otp' => [
            'hash' => Hash::make($code),
            'phone' => $normalPhone,
            'email' => $email,
            'sent_to' => $sentTo,
            'sent_at' => time(),
            'expires' => time() + self::TTL_MINUTES * 60,
            'attempts' => 0,
        ]]);

        return ['ok' => true, 'message' => 'Code sent by '.implode(' and ', $sentTo).'. It expires in '.self::TTL_MINUTES.' minutes.', 'sent_to' => $sentTo];
    }

    /** @return array{ok: bool, message: string} */
    public static function verify(string $code, string $phone): array
    {
        $otp = session('consent_otp');
        $code = preg_replace('/\D/', '', $code);

        if (! $otp) {
            return ['ok' => false, 'message' => 'Please tap “Send code” first.'];
        }
        if (time() > $otp['expires']) {
            session()->forget('consent_otp');

            return ['ok' => false, 'message' => 'That code has expired. Please send a new one.'];
        }
        if ($otp['phone'] && Sms::normalize($phone) !== $otp['phone']) {
            return ['ok' => false, 'message' => 'The phone number was changed after the code was sent. Please send a new code.'];
        }
        if ($otp['attempts'] >= self::MAX_ATTEMPTS) {
            session()->forget('consent_otp');

            return ['ok' => false, 'message' => 'Too many wrong tries. Please send a new code.'];
        }
        if (! Hash::check($code, $otp['hash'])) {
            $otp['attempts']++;
            session(['consent_otp' => $otp]);
            $left = self::MAX_ATTEMPTS - $otp['attempts'];

            return ['ok' => false, 'message' => 'That code isn’t right. '.($left > 0 ? "{$left} tries left." : 'Please send a new code.')];
        }

        session()->forget('consent_otp');
        session(['consent_otp_verified' => [
            'phone' => $otp['phone'] ?? Sms::normalize($phone),
            'via' => implode(' + ', $otp['sent_to']),
            'at' => time(),
        ]]);

        return ['ok' => true, 'message' => 'Thank you – your consent is confirmed.'];
    }

    /** The verified consent for this phone number, if still fresh. */
    public static function verifiedFor(?string $phone): ?array
    {
        $v = session('consent_otp_verified');
        if (! $v || time() - $v['at'] > self::VERIFIED_MINUTES * 60) {
            return null;
        }

        return $v['phone'] === Sms::normalize($phone) ? $v : null;
    }

    public static function forget(): void
    {
        session()->forget(['consent_otp', 'consent_otp_verified']);
    }

    public static function maskPhone(string $p): string
    {
        $local = str_starts_with($p, '254') ? '0'.substr($p, 3) : $p;

        return substr($local, 0, 4).str_repeat('•', max(0, strlen($local) - 7)).substr($local, -3);
    }

    public static function maskEmail(string $e): string
    {
        [$u, $d] = array_pad(explode('@', $e, 2), 2, '');

        return mb_substr($u, 0, 2).str_repeat('•', max(1, mb_strlen($u) - 2)).'@'.$d;
    }
}
