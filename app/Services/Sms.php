<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends SMS using the provider set in Admin → Settings → SMS.
 * The "advanta" driver posts JSON {apikey, partnerID, message, shortcode, mobile},
 * which Advanta and compatible Kenyan gateways (e.g. Celcom Africa) accept.
 */
class Sms
{
    public static function enabled(): bool
    {
        return (bool) config('psychoafia.sms.enabled');
    }

    /** 0712 345 678 / +254712345678 / 712345678 → 254712345678 */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '254'.substr($digits, 1);
        } elseif (strlen($digits) === 9 && in_array($digits[0], ['7', '1'], true)) {
            $digits = '254'.$digits;
        }

        return strlen($digits) >= 11 ? $digits : null;
    }

    /**
     * @return array{ok: bool, status: string, error: ?string, response: mixed}
     */
    public static function send(string $to, string $message): array
    {
        $s = config('psychoafia.sms');
        $mobile = self::normalize($to);

        if (! $mobile) {
            return ['ok' => false, 'status' => 'failed', 'error' => "Invalid phone number: {$to}", 'response' => null];
        }

        if (($s['provider'] ?? 'log') === 'log') {
            Log::info("[SMS test mode] To {$mobile}: {$message}");

            return ['ok' => true, 'status' => 'logged', 'error' => null, 'response' => 'Written to log (test mode)'];
        }

        foreach (['endpoint' => 'API endpoint', 'api_key' => 'API key', 'partner_id' => 'Partner ID', 'sender_id' => 'Sender ID'] as $key => $label) {
            if (blank($s[$key] ?? null)) {
                return ['ok' => false, 'status' => 'failed', 'error' => "SMS {$label} is not set.", 'response' => null];
            }
        }

        try {
            $response = Http::timeout(20)->acceptJson()->post($s['endpoint'], [
                'apikey' => $s['api_key'],
                'partnerID' => (string) $s['partner_id'],
                'message' => $message,
                'shortcode' => $s['sender_id'],
                'mobile' => $mobile,
            ]);

            $body = $response->json() ?? $response->body();
            $first = is_array($body) ? ($body['responses'][0] ?? $body) : [];
            // Advanta spells the key "respose-code" in some responses.
            $code = $first['response-code'] ?? $first['respose-code'] ?? null;
            $ok = $response->successful() && ((int) $code === 200 || ($code === null && ($first['success'] ?? false)));

            return [
                'ok' => $ok,
                'status' => $ok ? 'sent' : 'failed',
                'error' => $ok ? null : ($first['response-description'] ?? 'Provider returned HTTP '.$response->status()),
                'response' => $body,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 'failed', 'error' => $e->getMessage(), 'response' => null];
        }
    }
}
