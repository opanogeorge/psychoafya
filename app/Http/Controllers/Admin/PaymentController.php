<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Payment;
use App\Services\BookingFlow;
use App\Services\Mpesa;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::with('appointment:id,reference,full_name,phone', 'recorder:id,name')
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->method))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('mpesa_receipt', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhereHas('appointment', fn ($a) => $a->where('reference', 'like', $term)->orWhere('full_name', 'like', $term)));
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $paid = Payment::where('status', 'paid');
        $totals = [
            'today' => (clone $paid)->whereDate('paid_at', today())->sum('amount'),
            'month' => (clone $paid)->whereBetween('paid_at', [now()->startOfMonth(), now()])->sum('amount'),
            'mpesa_month' => (clone $paid)->where('method', 'mpesa')->whereBetween('paid_at', [now()->startOfMonth(), now()])->sum('amount'),
            'cash_due' => Appointment::where('payment_status', 'cash_due')->whereNotIn('status', ['cancelled'])->sum('amount_due'),
        ];

        return view('admin.payments.index', compact('payments', 'totals'));
    }

    /** Reception received cash (or a direct M-Pesa paybill payment) for this appointment. */
    public function recordCash(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'in:cash,mpesa'],
            'mpesa_receipt' => ['nullable', 'required_if:method,mpesa', 'string', 'max:30'],
        ], ['mpesa_receipt.required_if' => 'Enter the M-Pesa receipt number.']);

        Payment::create([
            'appointment_id' => $appointment->id,
            'user_id' => $appointment->user_id,
            'method' => $data['method'],
            'amount' => $data['amount'],
            'status' => 'paid',
            'mpesa_receipt' => $data['mpesa_receipt'] ?? null,
            'result_desc' => 'Recorded by staff',
            'recorded_by' => $request->user()->id,
            'paid_at' => now(),
        ]);

        $appointment->forceFill([
            'payment_status' => 'paid',
            'payment_method' => $data['method'],
            'paid_at' => now(),
        ])->save();

        BookingFlow::finalize($appointment);

        return back()->with('status', 'Payment of '.config('psychoafia.currency').' '.number_format((float) $data['amount']).' recorded.');
    }

    /** Send an M-Pesa prompt to the patient's phone (e.g. while they're on the phone with reception). */
    public function requestMpesa(Request $request, Appointment $appointment)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20']]);

        if (! $appointment->amount_due || (float) $appointment->amount_due <= 0) {
            return back()->with('status', 'There is no amount due on this appointment.');
        }

        try {
            Mpesa::stkPush($appointment, $data['phone']);
        } catch (\Throwable $e) {
            return back()->with('status', $e->getMessage());
        }

        $appointment->forceFill(['payment_status' => 'pending', 'payment_method' => 'mpesa'])->save();

        return back()->with('status', 'M-Pesa prompt sent to '.$data['phone'].'. Refresh this page in a minute to see the result.');
    }

    /** Set or change the amount due, or waive it. */
    public function adjust(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'action' => ['required', 'in:waive,set'],
            'amount_due' => ['nullable', 'required_if:action,set', 'numeric', 'min:0'],
        ]);

        if ($data['action'] === 'waive') {
            $appointment->forceFill(['payment_status' => 'waived'])->save();
            BookingFlow::finalize($appointment);

            return back()->with('status', 'Charge waived for '.$appointment->reference.'.');
        }

        $appointment->forceFill([
            'amount_due' => $data['amount_due'],
            'payment_status' => (float) $data['amount_due'] > 0 ? ($appointment->payment_status === 'paid' ? 'paid' : 'pending') : 'not_required',
        ])->save();

        return back()->with('status', 'Amount due updated.');
    }

    /** A payment link staff can send to the patient (SMS, WhatsApp). */
    public function link(Appointment $appointment)
    {
        return back()->with('pay_link', BookingFlow::payUrl($appointment));
    }

    /** Re-check a pending M-Pesa payment with Safaricom. */
    public function check(Payment $payment)
    {
        Mpesa::query($payment);

        return back()->with('status', 'Payment status: '.$payment->fresh()->status.'.');
    }
}
