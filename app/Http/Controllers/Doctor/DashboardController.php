<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Services\DoctorStats;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Clinician portal – overview. */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        \App\Services\TreatmentPlan::runDailyFallback();
        \App\Services\LicenseTracker::runDailyFallback();

        $doctor = $request->user()->load('doctorProfile', 'services');
        $mine = fn () => Appointment::submitted()->where('doctor_id', $doctor->id);

        // Week strip: ?week=-1 / +1 moves a week, ?day=YYYY-MM-DD picks the day.
        $offset = max(-52, min(52, (int) $request->query('week', 0)));
        $weekStart = now()->startOfWeek()->addWeeks($offset);
        $day = $request->filled('day') ? rescue(fn () => Carbon::parse($request->query('day'))->startOfDay(), null, false) : null;
        if (! $day || ! $day->between($weekStart, $weekStart->copy()->endOfWeek())) {
            $day = $offset === 0 ? today() : $weekStart->copy();
        }
        $week = collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i));
        $busyDays = $mine()->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('confirmed_for', [$weekStart, $weekStart->copy()->endOfWeek()])
            ->pluck('confirmed_for')->map(fn ($d) => $d->toDateString())->unique()->flip();

        $schedule = $mine()->with('service', 'latestTriage')
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereDate('confirmed_for', $day)
            ->priorityFirst()
            ->orderBy('confirmed_for')
            ->get();

        // Next request: mine first, then open requests for the services I offer.
        $nextRequest = $mine()->with('service')->where('status', 'pending')->priorityFirst()->orderBy('preferred_date')->first()
            ?? Appointment::submitted()->with('service')->whereNull('doctor_id')->where('status', 'pending')
                ->whereIn('service_id', $doctor->services->pluck('id'))->priorityFirst()->orderBy('preferred_date')->first();
        $nextConfirmed = $nextRequest ? null : $mine()->with('service')->where('status', 'confirmed')->where('confirmed_for', '>=', now())->orderBy('confirmed_for')->first();

        $open = Appointment::submitted()->with('service')
            ->whereNull('doctor_id')->where('status', 'pending')
            ->whereIn('service_id', $doctor->services->pluck('id'))
            ->priorityFirst()->orderBy('preferred_date')->limit(5)->get();

        $openNotes = ClinicalRecord::whereNull('signed_at')->whereHas('appointment', fn ($q) => $q->where('doctor_id', $doctor->id))->count();

        $tasks = [
            'requests' => $mine()->where('status', 'pending')->count() + Appointment::submitted()->whereNull('doctor_id')->where('status', 'pending')->whereIn('service_id', $doctor->services->pluck('id'))->count(),
            'notes' => $openNotes,
            'queue' => config('psychoafia.queue.enabled') ? \App\Services\ClinicQueue::query($doctor->id)->whereNull('called_at')->count() : null,
            'licence' => \App\Services\LicenseTracker::enabled() ? \App\Services\LicenseTracker::daysLeft($doctor) : null,
            'licence_state' => \App\Services\LicenseTracker::enabled() ? \App\Services\LicenseTracker::state($doctor) : null,
        ];

        $recent = $mine()->with('service')->where('status', 'completed')->latest('confirmed_for')->limit(5)->get();

        return view('doctor.dashboard', [
            'doctor' => $doctor,
            'stats' => DoctorStats::cards($doctor->id, $openNotes),
            'week' => $week,
            'weekOffset' => $offset,
            'day' => $day,
            'busyDays' => $busyDays,
            'schedule' => $schedule,
            'nextRequest' => $nextRequest,
            'nextConfirmed' => $nextConfirmed,
            'open' => $open,
            'tasks' => $tasks,
            'recent' => $recent,
            'mySessions' => \App\Models\ClinicSession::active()->ordered()->whereHas('doctors', fn ($q) => $q->whereKey($doctor->id))->get(),
            'workload' => \App\Services\Workload::summary($doctor->id),
        ]);
    }
}
