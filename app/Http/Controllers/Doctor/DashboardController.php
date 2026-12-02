<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        \App\Services\TreatmentPlan::runDailyFallback();
        \App\Services\LicenseTracker::runDailyFallback();

        $doctor = $request->user()->load('doctorProfile', 'services');
        $mine = Appointment::submitted()->where('doctor_id', $doctor->id);

        $stats = [
            'today' => (clone $mine)->where('status', 'confirmed')->whereDate('confirmed_for', today())->count(),
            'pending' => (clone $mine)->where('status', 'pending')->count(),
            'upcoming' => (clone $mine)->where('status', 'confirmed')->where('confirmed_for', '>=', now())->count(),
            'completed' => (clone $mine)->where('status', 'completed')->count(),
        ];

        $today = (clone $mine)->with('service')
            ->where('status', 'confirmed')
            ->whereDate('confirmed_for', today())
            ->priorityFirst()   // triage category, then Express, then time
            ->orderBy('confirmed_for')
            ->get();

        $workload = \App\Services\Workload::summary($doctor->id);

        // Sessions this clinician is on the rota for.
        $mySessions = \App\Models\ClinicSession::active()->ordered()
            ->whereHas('doctors', fn ($q) => $q->whereKey($doctor->id))
            ->get();

        $pending = (clone $mine)->with('service')
            ->where('status', 'pending')
            ->priorityFirst()
            ->orderBy('preferred_date')
            ->limit(8)
            ->get();

        // Unassigned requests for services this doctor offers – they can pick them up.
        $open = Appointment::submitted()->with('service')
            ->whereNull('doctor_id')
            ->where('status', 'pending')
            ->whereIn('service_id', $doctor->services->pluck('id'))
            ->priorityFirst()
            ->orderBy('preferred_date')
            ->limit(8)
            ->get();

        return view('doctor.dashboard', compact('doctor', 'stats', 'today', 'pending', 'open', 'mySessions', 'workload'));
    }
}
