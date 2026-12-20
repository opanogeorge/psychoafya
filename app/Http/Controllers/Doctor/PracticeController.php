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

    public function earnings(Request $request)
    {
        abort_unless(DoctorStats::earningsEnabled(), 404);
        $me = $request->user()->id;
        $share = DoctorStats::share();

        $months = collect(range(5, 0))->map(function ($i) use ($me, $share) {
            $m = now()->startOfMonth()->subMonths($i);
            $paid = DoctorStats::paid($me, $m, $m->copy()->endOfMonth());

            return ['label' => $m->format('M Y'), 'paid' => $paid, 'mine' => $paid * $share / 100];
        });

        $payments = Payment::with('appointment.service')->where('status', 'paid')
            ->whereHas('appointment', fn ($q) => $q->where('doctor_id', $me))
            ->latest('paid_at')->paginate(20);

        return view('doctor.practice.earnings', [
            'share' => $share,
            'months' => $months,
            'payments' => $payments,
            'last30' => DoctorStats::paid($me, now()->subDays(30), now()) * $share / 100,
            'thisMonth' => $months->last()['mine'],
        ]);
    }

    public function sessions(Request $request)
    {
        $me = $request->user()->id;

        return view('doctor.practice.sessions', [
            'mine' => ClinicSession::active()->ordered()->with('services')->whereHas('doctors', fn ($q) => $q->whereKey($me))->get(),
            'others' => ClinicSession::active()->ordered()->with('services')->whereDoesntHave('doctors', fn ($q) => $q->whereKey($me))->get(),
            'services' => $request->user()->services()->orderBy('name')->get(),
        ]);
    }
}
