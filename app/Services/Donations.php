<?php

namespace App\Services;

use App\Models\Donation;
use Illuminate\Support\Facades\Cache;

/** The care fund: totals, M-Pesa gifts, receipts and monthly reminders. */
class Donations
{
    /** Card / bank through Pesapal on the Donate page. */
    public static function cardEnabled(): bool
    {
        return (bool) config('psychoafia.donations.card', true) && Pesapal::configured();
    }

    public static function enabled(): bool
    {
        return (bool) config('psychoafia.donations.enabled', true);
    }

    public static function fundName(): string
    {
        return config('psychoafia.donations.fund_name') ?: config('psychoafia.name').' Care Fund';
    }

    public static function sessionCost(): int
    {
        return max(1, (int) config('psychoafia.donations.session_cost', 2500));
    }

    /** Preset amount buttons, e.g. [500, 1500, 2500, 5000, 10000]. */
    public static function amounts(): array
    {
        $list = collect(explode(',', (string) config('psychoafia.donations.amounts', '500,1500,2500,5000,10000')))
            ->map(fn ($v) => (int) preg_replace('/\D/', '', $v))->filter(fn ($v) => $v > 0)->unique()->values()->all();

        return $list ?: [500, 1500, 2500, 5000, 10000];
    }

    public static function uses(): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) config('psychoafia.donations.uses')))->map(fn ($l) => trim($l, " \t-•"))->filter()->values()->all();
    }

    /** "Funds 1 full therapy session." / "Funds about half a session." */
    public static function impact(int $amount): string
    {
        $cost = self::sessionCost();
        $n = $amount / $cost;
        if ($n >= 1) {
            $whole = (int) floor($n);

            return 'Funds '.$whole.' full therapy '.($whole === 1 ? 'session' : 'sessions').'.';
        }
        if ($n >= 0.5) {
            return 'Funds more than half a therapy session.';
        }

        return 'Every shilling goes towards a therapy session.';
    }

    /** Raised so far, sessions funded and number of donors (paid gifts only). */
    public static function stats(): array
    {
        $paid = Donation::paid();
        $raised = (float) (clone $paid)->sum('amount') + (float) config('psychoafia.donations.opening_total', 0);
        $donors = (clone $paid)->whereNotNull('phone')->distinct()->count('phone') + (clone $paid)->whereNull('phone')->count();

        return [
            'raised' => $raised,
            'sessions' => (int) floor($raised / self::sessionCost()),
            'donors' => $donors,
        ];
    }

    /** Create the donation and send the M-Pesa prompt. Throws with a readable message. */
    public static function start(array $data): Donation
    {
        $amount = (int) $data['amount'];
        [$msisdn, $body] = Mpesa::push($data['phone'], $amount, 'Donation', 'donation', 'DONATION');

        return Donation::create([
            'amount' => $amount,
            'frequency' => $data['frequency'],
            'method' => 'mpesa',
            'phone' => $msisdn,
            'name' => $data['anonymous'] ? null : ($data['name'] ?? null),
            'email' => $data['email'] ?? null,
            'message' => $data['message'] ?? null,
            'anonymous' => (bool) $data['anonymous'],
            'status' => 'pending',
            'user_id' => auth()->id(),
            'merchant_request_id' => $body['MerchantRequestID'] ?? null,
            'checkout_request_id' => $body['CheckoutRequestID'] ?? null,
        ]);
    }

    /** The status page polls this while the donor enters their PIN. */
    public static function refresh(Donation $d): void
    {
        if ($d->method === 'card') {
            Pesapal::refreshDonation($d);

            return;
        }
        if ($d->status !== 'pending' || ! $d->checkout_request_id || $d->created_at->gt(now()->subSeconds(20))) {
            return;
        }
        $body = Mpesa::queryCheckout($d->checkout_request_id);
        if ($body === null) {
            // Give up after 10 minutes with no answer.
            if ($d->created_at->lt(now()->subMinutes(10))) {
                self::markFailed($d, '1037', 'No response from the phone', []);
            }

            return;
        }
        (string) $body['ResultCode'] === '0'
            ? self::markPaid($d, null, $body)
            : self::markFailed($d, (string) $body['ResultCode'], $body['ResultDesc'] ?? 'Payment not completed', $body);
    }

    public static function handleCallback(Donation $d, array $stk, array $raw): void
    {
        if ($d->status === 'paid') {
            if ((string) ($stk['ResultCode'] ?? '') === '0' && ! $d->mpesa_receipt) {
                $items = collect($stk['CallbackMetadata']['Item'] ?? [])->pluck('Value', 'Name');
                $d->update(['mpesa_receipt' => $items->get('MpesaReceiptNumber'), 'raw_callback' => $raw]);
            }

            return;
        }
        if ((string) ($stk['ResultCode'] ?? '') === '0') {
            $items = collect($stk['CallbackMetadata']['Item'] ?? [])->pluck('Value', 'Name');
            self::markPaid($d, $items->get('MpesaReceiptNumber'), $raw, (float) $items->get('Amount'));
        } else {
            self::markFailed($d, (string) ($stk['ResultCode'] ?? ''), $stk['ResultDesc'] ?? 'Payment not completed', $raw);
        }
    }

    public static function markPaid(Donation $d, ?string $receipt, array $raw = [], ?float $paidAmount = null): void
    {
        $first = $d->status !== 'paid';
        $d->update([
            'status' => 'paid',
            // a donor may approve a different amount on the phone; record what actually arrived
            'amount' => $paidAmount && $paidAmount > 0 ? $paidAmount : $d->amount,
            'mpesa_receipt' => $receipt ?: $d->mpesa_receipt,
            'result_code' => '0',
            'result_desc' => 'Paid',
            'raw_callback' => $raw ?: $d->raw_callback,
            'paid_at' => $d->paid_at ?? now(),
            'next_reminder_on' => $d->frequency === 'monthly' ? now()->addMonthNoOverflow()->toDateString() : null,
        ]);

        if ($first) {
            rescue(fn () => self::thank($d), null, true);
        }
    }

    public static function markFailed(Donation $d, string $code, string $description, array $raw = []): void
    {
        if ($d->status === 'paid') {
            return;
        }
        $d->update(['status' => 'failed', 'result_code' => $code, 'result_desc' => $description, 'raw_callback' => $raw ?: $d->raw_callback]);
    }

    /** Receipt by email and SMS. */
    public static function thank(Donation $d): void
    {
        $fund = self::fundName();
        $amount = 'KES '.number_format((float) $d->amount);
        $hello = $d->name ? "Hello {$d->name}," : 'Hello,';
        $monthly = $d->frequency === 'monthly'
            ? "\n\nYou chose to give monthly. We will send you a reminder on ".$d->next_reminder_on->format('j F Y').' – nothing is taken from your M-Pesa automatically.'
            : '';

        if ($d->email) {
            Notifier::email(
                $d->email,
                "Thank you for your gift to the {$fund}",
                "{$hello}\n\nThank you for your gift of {$amount} to the {$fund}. ".self::impact((int) $d->amount)."\n\n".($d->method === 'card' ? 'Payment confirmation' : 'M-Pesa receipt').': '.($d->mpesa_receipt ?: $d->reference).$monthly,
                'donation_receipt',
                null,
                route('donate.index'),
                'Visit the Care Fund',
            );
        }
        if ($d->phone && Sms::enabled()) {
            Notifier::sms($d->phone, "Thank you for giving {$amount} to the {$fund}. Your gift helps someone get therapy they could not afford. Ref {$d->reference}.", 'donation_receipt');
        }
    }

    /** Monthly givers: a friendly reminder with a link (M-Pesa cannot take money automatically). */
    public static function sendMonthlyReminders(): int
    {
        $sent = 0;
        Donation::paid()->where('frequency', 'monthly')->whereNotNull('next_reminder_on')->whereDate('next_reminder_on', '<=', today())
            ->orderBy('id')->limit(200)->get()
            ->each(function (Donation $d) use (&$sent) {
                // Only the latest monthly gift from this number gets reminders.
                $d->update(['next_reminder_on' => null]);
                $newer = Donation::paid()->where('frequency', 'monthly')->where('phone', $d->phone)->where('id', '>', $d->id)->exists();
                if ($newer) {
                    return;
                }
                $link = route('donate.index', ['amount' => (int) $d->amount, 'monthly' => 1]);
                $fund = self::fundName();
                if ($d->phone && Sms::enabled()) {
                    Notifier::sms($d->phone, "Your monthly gift to the {$fund} is due. Give KES ".number_format((float) $d->amount)." here: {$link}", 'donation_reminder');
                }
                if ($d->email) {
                    Notifier::email($d->email, "Your monthly gift to the {$fund}", ($d->name ? "Hello {$d->name}," : 'Hello,')."\n\nThank you for choosing to give every month. Your next gift of KES ".number_format((float) $d->amount).' is due. It takes a minute with M-Pesa.', 'donation_reminder', null, $link, 'Give again');
                }
                $sent++;
            });

        return $sent;
    }

    /** Runs once a day when the scheduler isn't set up. */
    public static function runDailyFallback(): void
    {
        if (Cache::add('psychoafia:donation-reminders:'.today()->toDateString(), true, now()->endOfDay())) {
            rescue(fn () => self::sendMonthlyReminders(), null, true);
        }
    }
}
