<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\ClinicSession;
use App\Models\Payment;
use App\Services\DoctorStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Clinician portal: My patients, Clinical notes, Earnings, My sessions. */
class PracticeController extends Controller
{
    public function patients(Request $request)
    {
        $me = $request->user()->id;
        $q = trim((string) $request->q);

        // One row per person (patient account, or phone number for guest bookings), newest visit first.
        $rows = Appointment::submitted()->where('doctor_id', $me)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('full_name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('reference', $q)))
            ->selectRaw("MAX(id) as last_id, COUNT(*) as visits, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as seen")
            ->groupBy(DB::raw('COALESCE(user_id, phone)'))
            ->orderByDesc('last_id')
            ->paginate(25)->withQueryString();

        $latest = Appointment::with('service', 'clinicalRecord')->whereIn('id', $rows->pluck('last_id'))->get()->keyBy('id');

        return view('doctor.practice.patients', compact('rows', 'latest'));
    }

    public function notes(Request $request)
    {
        $me = $request->user()->id;
        $tab = $request->tab === 'signed' ? 'signed' : 'open';

        $records = ClinicalRecord::with('appointment.service')
            ->whereHas('appointment', fn ($q) => $q->where('doctor_id', $me))
            ->when($tab === 'open', fn ($q) => $q->whereNull('signed_at'), fn ($q) => $q->whereNotNull('signed_at'))
            ->latest($tab === 'open' ? 'updated_at' : 'signed_at')
            ->paginate(25)->withQueryString();

        // Seen but never clerked.
        $unclerked = Appointment::submitted()->with('service')->where('doctor_id', $me)
            ->where('status', 'completed')->whereDoesntHave('clinicalRecord')
            ->where('confirmed_for', '>=', now()->subDays(60))
            ->latest('confirmed_for')->limit(10)->get();

        return view('doctor.practice.notes', [
            'records' => $records, 'tab' => $tab, 'unclerked' => $unclerked,
            'counts' => [
                'open' => ClinicalRecord::whereNull('signed_at')->whereHas('appointment', fn ($q) => $q->where('doctor_id', $me))->count(),
                'signed' => ClinicalRecord::whereNotNull('signed_at')->whereHas('appointment', fn ($q) => $q->where('doctor_id', $me))->count(),
            ],
        ]);
    }

    public const PERIODS = [
        '7' => 'Last 7 days',
        '30' => 'Last 30 days',
        '90' => 'Last 90 days',
        'month' => 'This month',
        'last_month' => 'Last month',
        'year' => 'This year',
        'all' => 'All time',
    ];

    public function earnings(Request $request)
    {
        abort_unless(DoctorStats::earningsEnabled(), 404);
        $me = $request->user()->id;
        $share = DoctorStats::share();
        $period = array_key_exists((string) $request->period, self::PERIODS) ? (string) $request->period : '30';
        [$from, $to] = match ($period) {
            '7' => [now()->subDays(7), now()],
            '90' => [now()->subDays(90), now()],
            'month' => [now()->startOfMonth(), now()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'year' => [now()->startOfYear(), now()],
            'all' => [now()->subYears(50), now()],
            default => [now()->subDays(30), now()],
        };

        $base = fn () => Payment::where('status', 'paid')->whereBetween('paid_at', [$from, $to])
            ->whereHas('appointment', fn ($q) => $q->where('doctor_id', $me));
        $collected = (float) $base()->sum('amount');

        return view('doctor.practice.earnings', [
            'share' => $share,
            'period' => $period,
            'periods' => self::PERIODS,
            'collected' => $collected,
            'count' => $base()->count(),
            'mine' => $collected * $share / 100,
            'clinic' => $collected * (100 - $share) / 100,
            'payments' => $base()->with('appointment.service')->latest('paid_at')->paginate(20)->withQueryString(),
        ]);
    }
}
