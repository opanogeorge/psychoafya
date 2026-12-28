<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Support\Facades\URL;

/**
 * Booking → (payment) → confirmation.
 * A booking is "finalized" once it is paid, cash is chosen, or nothing is payable;
 * only then do the patient and staff get the "request received" messages.
 */
class BookingFlow
{
    public static function paymentsOn(): bool
    {
        $p = config('psychoafia.payments');

        return ! empty($p['enabled']) && (! empty($p['mpesa']) || ! empty($p['cash']));
    }

    /** Work out what (if anything) is owed for a new booking. Returns true if the patient must pay now. */
    public static function start(Appointment $appointment): bool
    {
        $appointment->loadMissing('service');
        $base = $appointment->service?->chargeAtBooking($appointment->doctor_id);
        $express = $appointment->is_express ? (float) ($appointment->express_fee ?? 0) : 0;
        // Express (VIP) adds its charge on top – even for services that are otherwise exempt.
        $total = ($base ?? 0) + $express;
        $charge = $total > 0 ? $total : null;

        if (! self::paymentsOn() || $charge === null) {
            $appointment->forceFill([
                'amount_due' => $charge,
                'payment_status' => 'not_required',
            ])->save();

            return false;
        }

        $payNow = (bool) config('psychoafia.payments.require_at_booking');

        $appointment->forceFill([
            'amount_due' => $charge,
            'payment_status' => $payNow ? 'pending' : 'cash_due',
            'payment_method' => $payNow ? null : 'cash',
        ])->save();

        return $payNow;
    }

    /** Payment methods this person may use. */
    public static function methods(Appointment $appointment): array
    {
        $p = config('psychoafia.payments');
        $methods = [];

        if (! empty($p['mpesa'])) {
            $methods['mpesa'] = 'M-Pesa';
        }
        if (! empty($p['card']) && Pesapal::configured()) {
            $methods['card'] = Pesapal::label();
        }
        $expressOnlineOnly = $appointment->is_express && config('psychoafia.express.require_online_payment') && (! empty($p['mpesa']) || isset($methods['card']));

        if (! empty($p['cash']) && ! $expressOnlineOnly && ($appointment->user_id || ! empty($p['guest_cash']))) {
            $methods['cash'] = 'Cash at the clinic';
        }

        return $methods;
    }

    public static function defaultMethod(Appointment $appointment): ?string
    {
        $methods = self::methods($appointment);
        $default = config('psychoafia.payments.default_method', 'mpesa');

        return isset($methods[$default]) ? $default : array_key_first($methods);
    }

    public static function chooseCash(Appointment $appointment): void
    {
        $appointment->forceFill(['payment_status' => 'cash_due', 'payment_method' => 'cash'])->save();
        self::finalize($appointment);
    }

    /** Send the "request received" messages – once. */
    public static function finalize(Appointment $appointment): void
    {
        if ($appointment->finalized_at) {
            return;
        }

        $appointment->forceFill(['finalized_at' => now()])->save();
        $appointment->load('service', 'doctor.doctorProfile');

        $body = implode("\n", array_filter([
            "New appointment request {$appointment->reference}",
            '',
            "Name: {$appointment->full_name}",
            "Phone: {$appointment->phone}",
            'Email: '.($appointment->email ?: '—'),
            'Service: '.($appointment->service?->name ?? 'Not sure yet'),
            'Clinician: '.($appointment->doctor?->display_name ?? 'Any available'),
            "Type: {$appointment->mode_label}",
            $appointment->remote_location ? "Patient location for video: {$appointment->remote_location}" : null,
            'Preferred: '.$appointment->preferred_date->format('D j M Y').", {$appointment->time_label}",
            $appointment->amount_due ? "Payment: {$appointment->payment_label} ({$appointment->amount_label})" : null,
        ], fn ($line) => $line !== null));

        if ($appointment->is_express) {
            $body = '⚡ '.mb_strtoupper(config('psychoafia.express.name', 'Express'))." – PRIORITY BOOKING. Please handle first.\n\n".$body;
        }

        Notifier::staff(
            ($appointment->is_express ? '⚡ '.config('psychoafia.express.name', 'Express').' – ' : '')."New booking request {$appointment->reference} – {$appointment->full_name}",
            $body,
            $appointment,
            route('admin.appointments.show', $appointment),
            sms: true,
        );

        Notifier::appointment($appointment, 'received');

        // The clinician: the one chosen/assigned, or the session rota if nobody was chosen.
        $appointment->doctor_id
            ? Notifier::doctorBooking($appointment)
            : Notifier::doctorsOpenRequest($appointment);
    }

    /** Is this booking being handled by its own patient account (so we use the portal pages)? */
    public static function inPortal(Appointment $appointment): bool
    {
        return $appointment->user_id && (int) auth()->id() === (int) $appointment->user_id;
    }

    /** Payment page: inside the patient portal for account holders, a signed public link for guests. */
    public static function payPageUrl(Appointment $appointment): string
    {
        return self::inPortal($appointment)
            ? route('patient.appointments.pay', $appointment->reference)
            : self::payUrl($appointment);
    }

    /** Link to the payment page that works without logging in (valid 3 days). */
    public static function payUrl(Appointment $appointment): string
    {
        return URL::temporarySignedRoute('appointments.pay', now()->addDays(3), ['reference' => $appointment->reference]);
    }

    public static function statusUrl(Appointment $appointment, Payment $payment): string
    {
        return URL::temporarySignedRoute('appointments.pay.status', now()->addHours(2), ['reference' => $appointment->reference, 'payment' => $payment->id]);
    }

    /** Where to send the person once the booking is complete. */
    public static function doneUrl(Appointment $appointment): string
    {
        return self::inPortal($appointment)
            ? route('patient.appointments.show', $appointment)
            : route('appointments.thanks');
    }
}
