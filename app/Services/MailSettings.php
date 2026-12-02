<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;

/**
 * Pushes the SMTP settings from Admin → Settings → Email into Laravel's mail config.
 */
class MailSettings
{
    public static function apply(): void
    {
        $s = config('psychoafia.email');

        if (empty($s['enabled']) || blank($s['host'] ?? null)) {
            // Not configured: write emails to the log instead of failing.
            config(['mail.default' => 'log']);
        } else {
            $ssl = ($s['encryption'] ?? 'tls') === 'ssl';

            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.scheme' => $ssl ? 'smtps' : 'smtp',
                'mail.mailers.smtp.encryption' => $ssl ? 'ssl' : (($s['encryption'] ?? 'tls') === 'none' ? null : 'tls'),
                'mail.mailers.smtp.host' => $s['host'],
                'mail.mailers.smtp.port' => (int) ($s['port'] ?: ($ssl ? 465 : 587)),
                'mail.mailers.smtp.username' => $s['username'] ?? null,
                'mail.mailers.smtp.password' => $s['password'] ?? null,
                'mail.mailers.smtp.timeout' => 20,
            ]);
        }

        if (filled($s['from_address'] ?? null)) {
            config([
                'mail.from.address' => $s['from_address'],
                'mail.from.name' => $s['from_name'] ?: config('psychoafia.name'),
            ]);
        }

        // Forget any mailer already built with old settings.
        try {
            Mail::purge('smtp');
            Mail::purge('log');
        } catch (\Throwable) {
            //
        }
    }

    public static function isLive(): bool
    {
        return config('mail.default') === 'smtp';
    }
}
