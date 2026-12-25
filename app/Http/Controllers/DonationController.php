<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Services\Donations;
use App\Services\Mpesa;
use Illuminate\Http\Request;

/** Public "Donate" page: sponsor therapy through the care fund with M-Pesa. */
class DonationController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Donations::enabled(), 404);
        Donations::runDailyFallback();

        $amounts = Donations::amounts();
        $preset = (int) $request->query('amount');
        $default = $preset > 0 ? $preset : (int) config('psychoafia.donations.default_amount', 2500);

        return view('donate.index', [
            'fund' => Donations::fundName(),
            'stats' => Donations::stats(),
            'uses' => Donations::uses(),
            'amounts' => $amounts,
            'default' => $default,
            'monthly' => $request->boolean('monthly'),
            'sessionCost' => Donations::sessionCost(),
            'mpesaReady' => Mpesa::configured(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Donations::enabled(), 404);
        $min = max(1, (int) config('psychoafia.donations.min_amount', 50));

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:'.$min, 'max:250000'],
            'frequency' => ['required', 'in:once,monthly'],
            'phone' => ['required', 'string', 'max:20'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'message' => ['nullable', 'string', 'max:500'],
            'anonymous' => ['nullable', 'boolean'],
        ], [
            'amount.min' => 'The smallest gift is KES '.number_format($min).'.',
            'amount.max' => 'For gifts above KES 250,000 please contact us.',
        ]);
        $data['anonymous'] = $request->boolean('anonymous');
        if (! config('psychoafia.donations.monthly', true)) {
            $data['frequency'] = 'once';
        }

        try {
            $donation = Donations::start($data);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['phone' => $e instanceof \RuntimeException ? $e->getMessage() : 'We could not reach M-Pesa. Please try again in a moment.']);
        }

        // Only this browser may see the status page.
        $request->session()->push('donations.mine', $donation->reference);

        return redirect()->route('donate.show', $donation);
    }

    public function show(Request $request, Donation $donation)
    {
        $this->authorizeView($request, $donation);

        return view('donate.show', ['donation' => $donation, 'fund' => Donations::fundName()]);
    }

    public function status(Request $request, Donation $donation)
    {
        $this->authorizeView($request, $donation);
        Donations::refresh($donation);
        $donation->refresh();

        return response()->json([
            'status' => $donation->status,
            'message' => $donation->status === 'failed' ? Mpesa::explain($donation->result_code, $donation->result_desc) : null,
        ]);
    }

    private function authorizeView(Request $request, Donation $donation): void
    {
        abort_unless(in_array($donation->reference, (array) $request->session()->get('donations.mine', []), true), 404);
    }
}
