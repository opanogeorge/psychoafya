<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\Payment;
use App\Services\Pesapal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Pesapal sends the customer back to return(), and its server calls ipn() whenever a payment changes. */
class PesapalController extends Controller
{
    public function return(Request $request)
    {
        $tracking = (string) $request->query('OrderTrackingId');
        abort_if($tracking === '', 404);

        $record = Pesapal::sync($tracking);

        if ($record instanceof Payment) {
            return redirect(Pesapal::waitingUrl($record));
        }
        if ($record instanceof Donation) {
            // The donor's own browser: allow the thank-you page.
            $request->session()->push('donations.mine', $record->reference);

            return redirect()->route('donate.show', $record);
        }

        return redirect()->route('home')->with('error', 'We could not find that payment. If money was taken, please contact us.');
    }

    public function ipn(Request $request, string $token)
    {
        abort_unless(hash_equals(Pesapal::ipnToken(), $token), 404);

        $tracking = (string) $request->input('OrderTrackingId');
        if ($tracking !== '') {
            try {
                Pesapal::sync($tracking);
            } catch (\Throwable $e) {
                Log::error('Pesapal IPN error: '.$e->getMessage());
            }
        }

        // Pesapal expects this acknowledgement.
        return response()->json([
            'orderNotificationType' => $request->input('OrderNotificationType', 'IPNCHANGE'),
            'orderTrackingId' => $tracking,
            'orderMerchantReference' => $request->input('OrderMerchantReference'),
            'status' => 200,
        ]);
    }
}
