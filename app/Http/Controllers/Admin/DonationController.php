<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Services\Donations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DonationController extends Controller
{
    private function filtered(Request $request)
    {
        return Donation::with('recorder')
            // Received gifts by default; "all" shows every attempt.
            ->when($request->input('status', 'paid') !== 'all', fn ($q) => $q->where('status', $request->input('status', 'paid')))
            ->when($request->filled('frequency'), fn ($q) => $q->where('frequency', $request->frequency))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->method))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('reference', 'like', $like)->orWhere('mpesa_receipt', 'like', $like));
            })
            ->latest();
    }

    public function index(Request $request)
    {
        $donations = $this->filtered($request)->paginate(25)->withQueryString();
        $filteredTotal = (float) $this->filtered($request)->where('status', 'paid')->sum('amount');
        $stats = Donations::stats();
        $paid = Donation::paid();
        $summary = [
            'this_month' => (float) (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
            'monthly_givers' => (clone $paid)->where('frequency', 'monthly')->where('paid_at', '>=', now()->subDays(45))->distinct()->count('phone'),
            'pending' => Donation::where('status', 'pending')->count(),
        ];

        return view('admin.donations.index', compact('donations', 'stats', 'summary', 'filteredTotal'));
    }

    /** Gifts received outside M-Pesa online (cash, bank transfer, M-Pesa paid directly to the till). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'method' => ['required', Rule::in(array_keys(\Illuminate\Support\Arr::except(Donation::METHODS, ['card'])))],
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'mpesa_receipt' => ['nullable', 'string', 'max:30'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:250'],
            'anonymous' => ['nullable', 'boolean'],
        ]);

        Donation::create([
            'amount' => $data['amount'],
            'frequency' => 'once',
            'method' => $data['method'],
            'name' => $request->boolean('anonymous') ? null : ($data['name'] ?? null),
            'phone' => filled($data['phone'] ?? null) ? (\App\Services\Sms::normalize($data['phone']) ?? $data['phone']) : null,
            'email' => $data['email'] ?? null,
            'mpesa_receipt' => $data['mpesa_receipt'] ?? null,
            'anonymous' => $request->boolean('anonymous'),
            'status' => 'paid',
            'paid_at' => $request->date('paid_at')->setTimeFrom(now()),
            'note' => $data['note'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Donation of KES '.number_format((float) $data['amount']).' recorded.');
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->get();
        $filename = 'donations-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Date', 'Amount (KES)', 'Frequency', 'Method', 'Status', 'Donor', 'Phone', 'Email', 'M-Pesa receipt', 'Message', 'Note']);
            foreach ($rows as $d) {
                fputcsv($out, [
                    $d->reference, ($d->paid_at ?? $d->created_at)->format('Y-m-d H:i'), (float) $d->amount, $d->frequency,
                    Donation::METHODS[$d->method] ?? $d->method, $d->status_label, $d->donor_label, $d->phone, $d->email,
                    $d->mpesa_receipt, $d->message, $d->note,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
