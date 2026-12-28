<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Safaricom Daraja – M-Pesa Express (STK push).
 * Settings: Admin → Settings → Payments & M-Pesa.
 */
class Mpesa
{
    public static function baseUrl(): string
    {
        return config('psychoafia.mpesa.environment') === 'live'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    public static function configured(): bool
    {
        $m = config('psychoafia.mpesa');

        return filled($m['consumer_key'] ?? null) && filled($m['consumer_secret'] ?? null)
            && filled($m['passkey'] ?? null) && filled($m['shortcode'] ?? null)
            && (($m['type'] ?? 'paybill') === 'paybill' || filled($m['till_number'] ?? null));
    }

    /** OAuth token, cached for 50 minutes (Daraja tokens last 1 hour). */
    public static function token(): string
    {
        $m = config('psychoafia.mpesa');
        $key = 'mpesa.token.'.md5($m['environment'].$m['consumer_key']);

        return Cache::remember($key, now()->addMinutes(50), function () use ($m) {
            $response = Http::withBasicAuth($m['consumer_key'], $m['consumer_secret'])
                ->timeout(20)
                ->get(self::baseUrl().'/oauth/v1/generate', ['grant_type' => 'client_credentials']);

            if (! $response->successful() || ! $response->json('access_token')) {
                throw new \RuntimeException('Daraja sign-in failed (check consumer key/secret and environment): '.($response->json('errorMessage') ?? $response->body()));
            }

            return $response->json('access_token');
        });
    }

    public static function forgetToken(): void
    {
        $m = config('psychoafia.mpesa');
        Cache::forget('mpesa.token.'.md5(($m['environment'] ?? '').($m['consumer_key'] ?? '')));
    }

    /** Secret part of the callback URL, derived from APP_KEY so it never needs configuring. */
    public static function callbackToken(): string
    {
        return substr(hash_hmac('sha256', 'mpesa-callback', (string) config('app.key')), 0, 32);
    }

    public static function callbackUrl(): string
    {
        $path = route('payments.mpesa.callback', self::callbackToken(), absolute: false);
        $base = rtrim(config('psychoafia.mpesa.callback_base_url') ?: config('app.url'), '/');

        return $base.$path;
    }

    /**
     * Send the "enter your M-Pesa PIN" prompt to the patient's phone.
     * Returns the Payment (status pending) or throws with a readable message.
     */
    public static function stkPush(Appointment $appointment, string $phone): Payment
    {
        $amount = (int) ceil((float) $appointment->amount_due);   // M-Pesa only accepts whole shillings
        [$msisdn, $body] = self::push($phone, $amount, 'Appt '.$appointment->reference, $appointment->reference);

        // Any earlier unfinished attempts are superseded.
        $appointment->payments()->where('status', 'pending')->where('method', 'mpesa')->update(['status' => 'cancelled']);

        return Payment::create([
            'appointment_id' => $appointment->id,
            'user_id' => $appointment->user_id,
            'method' => 'mpesa',
            'amount' => $amount,
            'phone' => $msisdn,
            'status' => 'pending',
            'merchant_request_id' => $body['MerchantRequestID'] ?? null,
            'checkout_request_id' => $body['CheckoutRequestID'] ?? null,
        ]);
    }

    /**
     * Send an STK push for any amount. Returns [msisdn, Daraja response] or throws with a readable message.
     * Used for appointment payments and for donations.
     */
    public static function push(string $phone, int $amount, string $description, string $logRef, ?string $accountReference = null): array
    {
        if (! self::configured()) {
            throw new \RuntimeException('M-Pesa is not set up yet. Please choose cash or call the clinic.');
        }

        $msisdn = Sms::normalize($phone);
        if (! $msisdn || ! preg_match('/^254(7|1)\d{8}$/', $msisdn)) {
            throw new \RuntimeException('Please enter a valid Safaricom number, e.g. 0712 345 678.');
        }

        $m = config('psychoafia.mpesa');
        $timestamp = now()->format('YmdHis');
        $isTill = ($m['type'] ?? 'paybill') === 'till';

        $payload = [
            'BusinessShortCode' => $m['shortcode'],
            'Password' => base64_encode($m['shortcode'].$m['passkey'].$timestamp),
            'Timestamp' => $timestamp,
            'TransactionType' => $isTill ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline',
            'Amount' => $amount,
            'PartyA' => $msisdn,
            'PartyB' => $isTill ? $m['till_number'] : $m['shortcode'],
            'PhoneNumber' => $msisdn,
            'CallBackURL' => self::callbackUrl(),
            'AccountReference' => mb_substr($accountReference ?: ($m['account_reference'] ?: 'PSYCHOAFIA'), 0, 12),
            'TransactionDesc' => mb_substr($description, 0, 13),
        ];

        $response = Http::withToken(self::token())->acceptJson()->timeout(30)
            ->post(self::baseUrl().'/mpesa/stkpush/v1/processrequest', $payload);

        if ($response->status() === 401) {
            self::forgetToken();
            $response = Http::withToken(self::token())->acceptJson()->timeout(30)
                ->post(self::baseUrl().'/mpesa/stkpush/v1/processrequest', $payload);
        }

        $body = $response->json() ?? [];

        if (! $response->successful() || ($body['ResponseCode'] ?? null) !== '0') {
            // Never log the request payload: it contains the password.
            Log::warning('STK push rejected', ['reference' => $logRef, 'response' => $body]);
            throw new \RuntimeException('M-Pesa could not send the payment request: '.($body['errorMessage'] ?? $body['ResponseDescription'] ?? 'HTTP '.$response->status()));
        }

        return [$msisdn, $body];
    }

    /** Ask Daraja for the result of an STK push. Returns the response, or null while it is still being processed. */
    public static function queryCheckout(string $checkoutRequestId): ?array
    {
        if (! self::configured()) {
            return null;
        }
        $m = config('psychoafia.mpesa');
        $timestamp = now()->format('YmdHis');

        try {
            $response = Http::withToken(self::token())->acceptJson()->timeout(20)
                ->post(self::baseUrl().'/mpesa/stkpushquery/v1/query', [
                    'BusinessShortCode' => $m['shortcode'],
                    'Password' => base64_encode($m['shortcode'].$m['passkey'].$timestamp),
                    'Timestamp' => $timestamp,
                    'CheckoutRequestID' => $checkoutRequestId,
                ]);
        } catch (\Throwable $e) {
            return null;
        }
        $body = $response->json() ?? [];

        return isset($body['ResultCode']) ? $body : null;
    }

    /** Ask Daraja for the result if the callback hasn't arrived (e.g. local testing without a tunnel). */
    public static function query(Payment $payment): void
    {
        if ($payment->status !== 'pending' || ! $payment->checkout_request_id) {
            return;
        }

        $body = self::queryCheckout($payment->checkout_request_id);
        if ($body === null) {
            return; // still being processed – try again later
        }

        if ((string) $body['ResultCode'] === '0') {
            // The query doesn't return the receipt number; the callback will fill it in if it arrives.
            self::markPaid($payment, null, $body);
        } else {
            self::markFailed($payment, (string) $body['ResultCode'], $body['ResultDesc'] ?? 'Payment not completed', $body);
        }
    }

    /** Handle Safaricom's callback. */
    public static function handleCallback(array $data): void
    {
        $stk = $data['Body']['stkCallback'] ?? null;
        if (! $stk || empty($stk['CheckoutRequestID'])) {
            return;
        }

        $payment = Payment::where('checkout_request_id', $stk['CheckoutRequestID'])->first();

        // Not an appointment payment? It may be a donation.
        if (! $payment) {
            if ($donation = \App\Models\Donation::where('checkout_request_id', $stk['CheckoutRequestID'])->first()) {
                Donations::handleCallback($donation, $stk, $data);
            }

            return;
        }
        if ($payment->status === 'paid') {
            return; // unknown or already handled (Safaricom can send duplicates)
        }

        if ((string) ($stk['ResultCode'] ?? '') === '0') {
            $items = collect($stk['CallbackMetadata']['Item'] ?? [])->pluck('Value', 'Name');

            // Guard against amount tampering.
            if ((int) $items->get('Amount') < (int) $payment->amount) {
                self::markFailed($payment, 'AMOUNT', 'Amount paid was less than the amount due', $data);

                return;
            }

            self::markPaid($payment, $items->get('MpesaReceiptNumber'), $data);
        } else {
            self::markFailed($payment, (string) ($stk['ResultCode'] ?? ''), $stk['ResultDesc'] ?? 'Payment not completed', $data);
        }
    }

    public static function markPaid(Payment $payment, ?string $receipt, array $raw = []): void
    {
        $payment->update([
            'status' => 'paid',
            'mpesa_receipt' => $receipt ?: $payment->mpesa_receipt,
            'result_code' => '0',
            'result_desc' => 'Paid',
            'raw_callback' => $raw ?: $payment->raw_callback,
            'paid_at' => $payment->paid_at ?? now(),
        ]);

        $appointment = $payment->appointment;
        $wasPaid = $appointment->payment_status === 'paid';

        $appointment->forceFill([
            'payment_status' => 'paid',
            'payment_method' => $payment->method === 'card' ? 'card' : 'mpesa',
            'paid_at' => $appointment->paid_at ?? now(),
        ])->save();

        if (! $wasPaid) {
            BookingFlow::finalize($appointment);
        }
    }

    public static function markFailed(Payment $payment, string $code, string $description, array $raw = []): void
    {
        $payment->update([
            'status' => 'failed',
            'result_code' => $code,
            'result_desc' => $description,
            'raw_callback' => $raw ?: $payment->raw_callback,
        ]);

        $appointment = $payment->appointment;
        if ($appointment->payment_status === 'pending') {
            $appointment->forceFill(['payment_status' => 'failed'])->save();
        }
    }

    /** Friendlier wording for common STK result codes. */
    public static function explain(?string $code, ?string $fallback = null): string
    {
        return match ($code) {
            '1032' => 'The payment request was cancelled on the phone.',
            '1037' => 'The phone could not be reached or the request timed out. Make sure the phone is on and unlocked, then try again.',
            '1' => 'There is not enough money in the M-Pesa account.',
            '2001' => 'The M-Pesa PIN entered was wrong.',
            '1001' => 'Another M-Pesa transaction is in progress on this phone. Wait a minute and try again.',
            'AMOUNT' => 'The amount paid was less than the amount due. Please contact the clinic.',
            default => $fallback ?: 'The payment was not completed.',
        };
    }

    /** Settings → Payments "Test connection". */
    public static function test(): string
    {
        self::forgetToken();
        self::token();

        return 'Connected to Daraja '.(config('psychoafia.mpesa.environment') === 'live' ? 'LIVE' : 'sandbox').'. Callback URL: '.self::callbackUrl();
    }
}
