<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ContactMessage;
use App\Models\Service;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        \App\Services\TreatmentPlan::runDailyFallback();
        \App\Services\LicenseTracker::runDailyFallback();
        \App\Services\ReferralOffers::runFallback();

        $stats = [
            'pending' => Appointment::submitted()->where('status', 'pending')->count(),
            'today' => Appointment::submitted()->where('status', 'confirmed')
                ->whereDate('confirmed_for', today())->count(),
            'this_week' => Appointment::submitted()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'unread' => ContactMessage::unread()->count(),
            'services' => Service::active()->count(),
            'express' => Appointment::submitted()->where('is_express', true)->where('status', 'pending')->count(),
            'unassigned' => Appointment::submitted()->whereNull('doctor_id')->whereIn('status', ['pending', 'confirmed'])->count(),
            'patients' => User::role('patient')->count(),
            'doctors' => User::role('doctor')->where('status', 'active')->count(),
        ];

        // Clinicians waiting for either approval: the account, and/or a licence to verify.
        $pendingDoctors = User::role('doctor')
            ->where(fn ($q) => $q->where('status', 'pending')
                ->when(config('psychoafia.licenses.enabled'), fn ($w) => $w->orWhere(fn ($x) => $x->where('status', 'active')->whereHas('latestLicense', fn ($l) => $l->where('status', 'unverified')))))
            ->with(['doctorProfile', 'latestLicense'])->latest()->get();

        $pending = Appointment::submitted()->with('service')
            ->where('status', 'pending')
            ->priorityFirst()
            ->orderBy('preferred_date')
            ->limit(6)
            ->get();

        $upcoming = Appointment::submitted()->with(['service', 'doctor.doctorProfile'])
            ->where('status', 'confirmed')
            ->where('confirmed_for', '>=', now()->startOfDay())
            ->orderBy('confirmed_for')
            ->orderByDesc('is_express')
            ->limit(6)
            ->get();

        // Getting-started checklist – disappears once everything is done.
        $setup = collect([
            ['Add your clinic contact details', config('psychoafia.contact.phone') !== '+254 700 000 000', route('admin.settings.edit', 'contact')],
            ['Upload your logo', filled(config('psychoafia.branding.logo')) || file_exists(public_path('images/logo.png')), route('admin.settings.edit', 'general')],
            ['Set up email (SMTP)', (bool) config('psychoafia.email.enabled'), route('admin.settings.edit', 'email')],
            ['Set up SMS', (bool) config('psychoafia.sms.enabled'), route('admin.settings.edit', 'sms')],
            ['Add or approve a clinician', $stats['doctors'] > 0, route('admin.doctors.index')],
            ['Review your services and fees', Service::whereNotNull('fee')->exists(), route('admin.services.index')],
        ])->map(fn ($item) => ['label' => $item[0], 'done' => $item[1], 'url' => $item[2]]);

        return view('admin.dashboard', compact('stats', 'pending', 'upcoming', 'pendingDoctors', 'setup'));
    }
}
