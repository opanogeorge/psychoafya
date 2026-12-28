<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use App\Services\BookingFlow;
use App\Services\Mpesa;
use App\Services\Pesapal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class PaymentController extends Controller
{
    /** Payment page shown straight after booking (or from "Pay now" in the patient portal). */
    public function show(Request $request, string $reference)
    {
        $appointment = $this->findAuthorized($request, $reference);

        if (! $appointment->needsPayment()) {
            return redirect(BookingFlow::doneUrl($appointment))->with('appointment_id', $appointment->id);
        }

        $methods = BookingFlow::methods($appointment);
        abort_if($methods === [], 503, 'No payment method is available. Please call the clinic.');

        return view('payments.pay', [
            'portal' => $this->portal($request),
            'appointment' => $appointment->load('service'),
            'methods' => $methods,
            'defaultMethod' => old('method', BookingFlow::defaultMethod($appointment)),
            'lastFailure' => $appointment->payments()->where('status', 'failed')->first(),
            'mpesaReady' => Mpesa::configured(),
            'cardLabel' => Pesapal::label(),
        ]);
    }

    public function pay(Request $request, string $reference)
    {
        $appointment = $this->findAuthorized($request, $reference);

        if (! $appointment->needsPayment()) {
            return redirect(BookingFlow::doneUrl($appointment));
        }

        $methods = BookingFlow::methods($appointment);
        $data = $request->validate([
            'method' => ['required', 'in:'.implode(',', array_keys($methods))],
            'phone' => ['required_if:method,mpesa', 'nullable', 'string', 'max:20'],
        ], ['phone.required_if' => 'Enter the M-Pesa phone number that should receive the payment prompt.']);

        if ($data['method'] === 'cash') {
            BookingFlow::chooseCash($appointment);

            return redirect(BookingFlow::doneUrl($appointment))
                ->with('appointment_id', $appointment->id)
                ->with('status', "Booking {$appointment->reference} received. Please pay {$appointment->amount_label} in cash at the clinic.");
        }

        if ($data['method'] === 'card') {
            try {
                return redirect()->away(Pesapal::startAppointment($appointment, $this->portal($request)));
            } catch (\Throwable $e) {
                report($e);

                return back()->withInput()->withErrors(['method' => $e instanceof \RuntimeException ? $e->getMessage() : 'We could not open the card payment page. Please try again or choose M-Pesa.']);
            }
        }

        try {
            $payment = Mpesa::stkPush($appointment, $data['phone']);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['phone' => $e->getMessage()]);
        }

        $appointment->forceFill(['payment_status' => 'pending', 'payment_method' => 'mpesa'])->save();

        // Redirect (not render) so refreshing the page never sends a second M-Pesa prompt.
        if ($this->portal($request)) {
            return redirect()->route('patient.appointments.pay.waiting', [$appointment->reference, $payment->id]);
        }

        return redirect(URL::temporarySignedRoute('appointments.pay.waiting', now()->addHours(2), [
            'reference' => $appointment->reference,
            'payment' => $payment->id,
        ]));
    }

    public function waiting(Request $request, string $reference, Payment $payment)
    {
        $appointment = $this->findAuthorized($request, $reference);
        abort_unless((int) $payment->appointment_id === (int) $appointment->id, 404);

        return view('payments.waiting', [
            'portal' => $this->portal($request),
            'appointment' => $appointment,
            'payment' => $payment,
            'card' => $payment->method === 'card',
            'statusUrl' => BookingFlow::statusUrl($appointment, $payment),
            'retryUrl' => $this->portal($request)
                ? route('patient.appointments.pay', $appointment->reference)
                : BookingFlow::payUrl($appointment),
            'doneUrl' => BookingFlow::doneUrl($appointment),
        ]);
    }

    /** Polled every few seconds by the waiting page. */
    public function status(Request $request, string $reference, Payment $payment)
    {
        $appointment = $this->findAuthorized($request, $reference);
        abort_unless((int) $payment->appointment_id === (int) $appointment->id, 404);

        // If Safaricom's callback hasn't arrived after ~25 seconds, ask Daraja directly.
        if ($payment->method === 'card' && $payment->status !== 'paid') {
            Pesapal::refreshPayment($payment);
            $payment->refresh();
        } elseif ($payment->status === 'pending' && $payment->created_at->diffInSeconds(now()) > 25) {
            Mpesa::query($payment);
            $payment->refresh();
        }
        $card = $payment->method === 'card';

        return response()->json([
            'status' => $payment->status,
            'receipt' => $payment->mpesa_receipt,
            'message' => match ($payment->status) {
                'paid' => 'Payment received'.($payment->mpesa_receipt ? ($card ? " – confirmation {$payment->mpesa_receipt}" : " – M-Pesa receipt {$payment->mpesa_receipt}") : '').'.',
                'failed' => $card ? ($payment->result_desc ?: 'The card or bank payment was not completed.') : Mpesa::explain($payment->result_code, $payment->result_desc),
                'cancelled' => 'This payment request was replaced by a newer one.',
                default => $card ? 'Waiting for the bank to confirm your payment…' : 'Waiting for you to enter your M-Pesa PIN…',
            },
        ]);
    }

    /** Safaricom calls this URL with the result. It is secret (derived from APP_KEY) and CSRF-exempt. */
    public function callback(Request $request, string $token)
    {
        abort_unless(hash_equals(Mpesa::callbackToken(), $token), 404);

        try {
            Mpesa::handleCallback($request->json()->all());
        } catch (\Throwable $e) {
            Log::error('M-Pesa callback error: '.$e->getMessage());
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    /** Pages opened from the patient portal use the portal layout and portal links. */
    private function portal(Request $request): bool
    {
        return $request->routeIs('patient.*');
    }

    /** Signed link (guests) or the patient who owns the booking. */
    private function findAuthorized(Request $request, string $reference): Appointment
    {
        $appointment = Appointment::where('reference', $reference)->firstOrFail();

        $isOwner = $request->user() && $appointment->user_id && (int) $request->user()->id === (int) $appointment->user_id;

        abort_unless($isOwner || $request->hasValidSignature(), 403, 'This payment link has expired. Please log in or call the clinic.');

        return $appointment;
    }
}
