<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Donation;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * Card and bank payments through Pesapal API 3.0 (hosted payment page).
 * Flow: SubmitOrderRequest → customer pays on Pesapal → callback + IPN → GetTransactionStatus.
 */
class Pesapal
{
    public static function configured(): bool
    {
        return filled(config('psychoafia.pesapal.consumer_key')) && filled(config('psychoafia.pesapal.consumer_secret'));
    }

    public static function label(): string
    {
        return config('psychoafia.pesapal.label') ?: 'Card or bank';
    }

    private static function baseUrl(): string
    {
        return config('psychoafia.pesapal.environment') === 'live'
            ? 'https://pay.pesapal.com/v3'
            : 'https://cybqa.pesapal.com/pesapalv3';
    }

    private static function cacheKey(string $what): string
    {
        return 'pesapal:'.$what.':'.md5(config('psychoafia.pesapal.environment').'|'.config('psychoafia.pesapal.consumer_key'));
    }

    /** Bearer token (Pesapal tokens last 5 minutes). */
    private static function token(): string
    {
        return Cache::remember(self::cacheKey('token'), 240, function () {
            $response = Http::acceptJson()->asJson()->timeout(20)->post(self::baseUrl().'/api/Auth/RequestToken', [
                'consumer_key' => config('psychoafia.pesapal.consumer_key'),
                'consumer_secret' => config('psychoafia.pesapal.consumer_secret'),
            ]);
            $token = $response->json('token');
            if (! $response->successful() || blank($token)) {
                throw new \RuntimeException('Pesapal sign-in failed: '.($response->json('error.message') ?? $response->json('message') ?? 'HTTP '.$response->status()).'. Check the consumer key and secret.');
            }

            return $token;
        });
    }

    private static function api(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withToken(self::token())->acceptJson()->asJson()->timeout(30);
    }

    /** Secret part of the IPN address (derived from APP_KEY). */
    public static function ipnToken(): string
    {
        return substr(hash_hmac('sha256', 'pesapal-ipn', (string) config('app.key')), 0, 32);
    }

    public static function publicBase(): string
    {
        return rtrim(config('psychoafia.pesapal.callback_base_url') ?: config('psychoafia.mpesa.callback_base_url') ?: config('app.url'), '/');
    }

    public static function ipnUrl(): string
    {
        return self::publicBase().'/payments/pesapal/ipn/'.self::ipnToken();
    }

    /** Registers our IPN address with Pesapal once and remembers the ipn_id. */
    private static function ipnId(): string
    {
        $key = self::cacheKey('ipn').':'.md5(self::ipnUrl());

        return Cache::rememberForever($key, function () {
            $response = self::api()->post(self::baseUrl().'/api/URLSetup/RegisterIPN', [
                'url' => self::ipnUrl(),
                'ipn_notification_type' => 'GET',
            ]);
            $id = $response->json('ipn_id');
            if (! $response->successful() || blank($id)) {
                throw new \RuntimeException('Pesapal did not accept the notification address: '.($response->json('error.message') ?? 'HTTP '.$response->status()));
            }

            return $id;
        });
    }

    /** Create the order and return [order_tracking_id, redirect_url]. */
    private static function submit(string $merchantRef, float $amount, string $description, string $callbackUrl, ?string $cancelUrl, array $billing): array
    {
        if (! self::configured()) {
            throw new \RuntimeException('Card and bank payments are not set up yet. Please choose M-Pesa or call the clinic.');
        }

        $name = trim((string) ($billing['name'] ?? ''));
        $parts = $name !== '' ? preg_split('/\s+/', $name) : [];
        $phone = filled($billing['phone'] ?? null) ? (Sms::normalize($billing['phone']) ?? $billing['phone']) : null;

        $payload = [
            'id' => mb_substr($merchantRef, 0, 50),
            'currency' => config('psychoafia.pesapal.currency') ?: 'KES',
            'amount' => round($amount, 2),
            'description' => mb_substr($description, 0, 100),
            'callback_url' => $callbackUrl,
            'notification_id' => self::ipnId(),
            'billing_address' => array_filter([
                'email_address' => $billing['email'] ?? null,
                'phone_number' => $phone,
                'country_code' => 'KE',
                'first_name' => $parts[0] ?? null,
                'last_name' => count($parts) > 1 ? end($parts) : null,
            ]),
        ];
        if ($cancelUrl) {
            $payload['cancellation_url'] = $cancelUrl;
        }

        $response = self::api()->post(self::baseUrl().'/api/Transactions/SubmitOrderRequest', $payload);
        $body = $response->json() ?? [];

        if (! $response->successful() || blank($body['redirect_url'] ?? null) || filled($body['error'] ?? null)) {
            Log::warning('Pesapal order rejected', ['reference' => $merchantRef, 'response' => $body]);
            throw new \RuntimeException('The card payment page could not be opened: '.(data_get($body, 'error.message') ?? $body['message'] ?? 'HTTP '.$response->status()).'.');
        }

        return [$body['order_tracking_id'], $body['redirect_url']];
    }

    /** GetTransactionStatus – null if Pesapal can't be reached. */
    public static function status(string $trackingId): ?array
    {
        try {
            $response = self::api()->get(self::baseUrl().'/api/Transactions/GetTransactionStatus', ['orderTrackingId' => $trackingId]);
        } catch (\Throwable $e) {
            Log::warning('Pesapal status check failed: '.$e->getMessage());

            return null;
        }

        return $response->successful() ? ($response->json() ?? null) : null;
    }

    /* ---------------- Appointments ---------------- */

    /** Start a card/bank payment for an appointment; returns the Pesapal page to send the patient to. */
    public static function startAppointment(Appointment $appointment, bool $portal): string
    {
        $amount = (float) $appointment->amount_due;

        // Any earlier unfinished attempts are superseded.
        $appointment->payments()->where('status', 'pending')->update(['status' => 'cancelled']);

        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'user_id' => $appointment->user_id,
            'method' => 'card',
            'amount' => $amount,
            'phone' => Sms::normalize((string) $appointment->phone),
            'status' => 'pending',
        ]);
        $ref = 'APT-'.$appointment->reference.'-'.$payment->id;

        try {
            [$tracking, $url] = self::submit($ref, $amount, 'Appointment '.$appointment->reference.' – '.config('psychoafia.name'),
                route('pesapal.return'),
                $portal ? route('patient.appointments.pay', $appointment->reference) : BookingFlow::payUrl($appointment),
                ['name' => $appointment->full_name, 'email' => $appointment->email, 'phone' => $appointment->phone]);
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed', 'result_code' => 'OPEN', 'result_desc' => $e->getMessage()]);
            throw $e;
        }

        $payment->update(['merchant_request_id' => $ref, 'checkout_request_id' => $tracking]);
        $appointment->forceFill(['payment_status' => 'pending', 'payment_method' => 'card'])->save();

        return $url;
    }

    /** Update an appointment payment from Pesapal's status. */
    public static function refreshPayment(Payment $payment): void
    {
        if ($payment->method !== 'card' || ! $payment->checkout_request_id || in_array($payment->status, ['paid', 'cancelled'], true)) {
            return;
        }
        $s = self::status($payment->checkout_request_id);
        if ($s === null) {
            return;
        }

        match ((int) ($s['status_code'] ?? 0)) {
            1 => Mpesa::markPaid($payment, $s['confirmation_code'] ?? null, $s),
            2 => Mpesa::markFailed($payment, 'CARD', self::failText($s), $s),
            3 => self::reversed($payment, $s),
            default => $payment->created_at->lt(now()->subHours(2))
                ? Mpesa::markFailed($payment, 'CARD', 'The card or bank payment was not completed.', $s)
                : null,
        };
    }

    private static function reversed(Payment $payment, array $s): void
    {
        Log::warning('Pesapal payment reversed', ['payment' => $payment->id, 'confirmation' => $s['confirmation_code'] ?? null]);
        $payment->update(['result_code' => 'REVERSED', 'result_desc' => 'Payment reversed by the bank or card issuer', 'raw_callback' => $s]);
    }

    private static function failText(array $s): string
    {
        $why = trim((string) ($s['description'] ?? ''));

        return 'The card or bank payment did not go through'.($why !== '' ? ': '.$why : '.');
    }

    /* ---------------- Donations ---------------- */

    /** Start a card/bank donation; returns [Donation, Pesapal page URL]. */
    public static function startDonation(array $data): array
    {
        $donation = Donation::create([
            'amount' => (int) $data['amount'],
            'frequency' => $data['frequency'],
            'method' => 'card',
            'phone' => filled($data['phone'] ?? null) ? (Sms::normalize($data['phone']) ?? $data['phone']) : null,
            'name' => $data['anonymous'] ? null : ($data['name'] ?? null),
            'email' => $data['email'] ?? null,
            'message' => $data['message'] ?? null,
            'anonymous' => (bool) $data['anonymous'],
            'status' => 'pending',
            'user_id' => auth()->id(),
        ]);
        $ref = 'DON-'.$donation->reference;

        try {
            [$tracking, $url] = self::submit($ref, (float) $donation->amount, 'Donation to the '.Donations::fundName(),
                route('pesapal.return'), route('donate.index'),
                ['name' => $data['anonymous'] ? null : ($data['name'] ?? null), 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null]);
        } catch (\Throwable $e) {
            $donation->update(['status' => 'failed', 'result_code' => 'OPEN', 'result_desc' => $e->getMessage()]);
            throw $e;
        }

        $donation->update(['merchant_request_id' => $ref, 'checkout_request_id' => $tracking]);

        return [$donation, $url];
    }

    public static function refreshDonation(Donation $d): void
    {
        if ($d->method !== 'card' || ! $d->checkout_request_id || $d->status === 'paid') {
            return;
        }
        $s = self::status($d->checkout_request_id);
        if ($s === null) {
            return;
        }

        match ((int) ($s['status_code'] ?? 0)) {
            1 => Donations::markPaid($d, $s['confirmation_code'] ?? null, $s, (float) ($s['amount'] ?? 0)),
            2 => Donations::markFailed($d, 'CARD', self::failText($s), $s),
            3 => $d->update(['result_code' => 'REVERSED', 'result_desc' => 'Payment reversed by the bank or card issuer', 'raw_callback' => $s]),
            default => $d->created_at->lt(now()->subHours(2))
                ? Donations::markFailed($d, 'CARD', 'The card or bank payment was not completed.', $s)
                : null,
        };
    }

    /* ---------------- Callback & IPN ---------------- */

    /** Find what an OrderTrackingId belongs to and bring it up to date. */
    public static function sync(string $trackingId): Payment|Donation|null
    {
        if ($payment = Payment::where('checkout_request_id', $trackingId)->where('method', 'card')->first()) {
            self::refreshPayment($payment);

            return $payment->fresh();
        }
        if ($donation = Donation::where('checkout_request_id', $trackingId)->where('method', 'card')->first()) {
            self::refreshDonation($donation);

            return $donation->fresh();
        }

        return null;
    }

    /** Where to send the patient back to after paying on Pesapal. */
    public static function waitingUrl(Payment $payment): string
    {
        $appointment = $payment->appointment;
        if (auth()->check() && (int) auth()->id() === (int) $appointment->user_id) {
            return route('patient.appointments.pay.waiting', [$appointment->reference, $payment->id]);
        }

        return URL::temporarySignedRoute('appointments.pay.waiting', now()->addHours(2), [
            'reference' => $appointment->reference,
            'payment' => $payment->id,
        ]);
    }

    /** Settings → "Test connection". */
    public static function test(): string
    {
        Cache::forget(self::cacheKey('token'));
        self::token();
        $id = self::ipnId();

        return 'Connected to Pesapal ('.(config('psychoafia.pesapal.environment') === 'live' ? 'live' : 'sandbox').'). Notification address registered: '.self::ipnUrl().' (IPN ID '.$id.').';
    }
}
