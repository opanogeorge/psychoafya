<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingFlow;
use App\Services\ClinicSchedule;
use App\Services\EmailVerification;
use App\Services\Notifier;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function create(Request $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $services = Service::active()->ordered()->get();
        $selected = $services->firstWhere('slug', $request->query('service'))?->id;

        // Approved, public doctors with the services they offer (used to filter the doctor list).
        // Only clinicians with a current licence can be chosen (everyone still shows on the Our team pages).
        $doctors = User::publicDoctors()->licensed()->with('services:id')->get();
        $selectedDoctor = $doctors->firstWhere('id', (int) $request->query('doctor'))?->id;

        // Logged-in patients get their details filled in for them.
        $user = $request->user();
        $prefill = $user && $user->isPatient()
            ? ['full_name' => $user->name, 'phone' => $user->phone, 'email' => $user->email,
                'date_of_birth' => $user->patientProfile?->date_of_birth?->toDateString(), 'gender' => $user->patientProfile?->gender]
            : [];

        // ?mode=telepsychiatry (from the Telepsychiatry page / patient portal) starts on "Remotely by video".
        $wantsVideo = $request->query('mode') === 'telepsychiatry' || $request->query('service') === 'telepsychiatry';
        $defaultMode = $wantsVideo && config('psychoafia.telepsychiatry.enabled') ? 'telepsychiatry' : 'in_person';

        // Coming from a self-assessment result: offer to share it with the clinician.
        $screening = $user && $user->isPatient() && $request->filled('screening_id')
            ? \App\Models\SelfScreening::where('user_id', $user->id)->find($request->query('screening_id'))
            : null;

        // Open days, sessions and places left, for the booking calendar.
        $availability = ClinicSchedule::availability(
            today(),
            today()->addDays((int) config('psychoafia.booking.max_days_ahead', 180))
        );

        return view('appointments.create', compact('services', 'selected', 'doctors', 'selectedDoctor', 'prefill', 'defaultMode', 'screening', 'availability'));
    }

    public function store(StoreAppointmentRequest $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        // Honeypot – silently accept bots without saving anything.
        if (filled($request->input('website'))) {
            return redirect()->route('appointments.thanks');
        }

        $user = $request->user();

        // Re-check the place inside a transaction (locking the session row) so two people can't take the last place at once.
        $appointment = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $user) {
            \App\Models\ClinicSession::where('key', $request->input('preferred_time'))->lockForUpdate()->first();

            $check = ClinicSchedule::check(
                $request->input('preferred_date'),
                $request->input('preferred_time'),
                $request->input('mode'),
                null,
                $request->filled('service_id') ? (int) $request->input('service_id') : null,
                $request->filled('doctor_id') ? (int) $request->input('doctor_id') : null,
                $request->boolean('is_express'),
            );
            if (! $check['ok']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['preferred_time' => $check['message']]);
            }

            // Express (VIP): extra charge from the service, or the default surcharge.
            $service = $request->filled('service_id') ? \App\Models\Service::find($request->input('service_id')) : null;
            $express = $request->boolean('is_express') && config('psychoafia.express.enabled');
            $expressFee = $express
                ? ($service ? $service->expressCharge() : (config('psychoafia.express.surcharge_type') === 'fixed' ? (float) config('psychoafia.express.surcharge') : null))
                : null;

            // Only one clinician works in this session? Assign them straight away.
            $doctorId = $request->input('doctor_id')
                ?: ClinicSchedule::soleDoctor($request->input('preferred_date'), $request->input('preferred_time'), $service?->id);

            return Appointment::create([
            'overbooked' => $check['overbooked'],
            'is_express' => $express,
            'express_fee' => $expressFee,
            ...$request->safe()->except(['consent', 'telehealth_consent', 'treatment_consent', 'consent_code']),
            ...(($cv = \App\Services\ConsentOtp::verifiedFor($request->input('phone'))) ? [
                'treatment_consent_at' => now(),
                'consent_verified_at' => \Illuminate\Support\Carbon::createFromTimestamp($cv['at']),
                'consent_verified_via' => mb_substr($cv['via'], 0, 150),
            ] : ['treatment_consent_at' => $request->boolean('treatment_consent') ? now() : null]),
            'treatment_consent_text' => $request->boolean('treatment_consent') ? \App\Models\Service::find($request->input('service_id'))?->consentText() : null,
            'telehealth_consent_at' => $request->input('mode') === 'telepsychiatry' ? now() : null,
            'remote_location' => $request->input('mode') === 'telepsychiatry' ? $request->input('remote_location') : null,
            'user_id' => $user?->isPatient() ? $user->id : null,
            'is_first_visit' => $request->boolean('is_first_visit'),
            'consent_at' => now(),
            'status' => 'pending',
            'ip_address' => $request->ip(),
            'doctor_id' => $doctorId ?: null,
            ]);
        });

        \App\Services\ConsentOtp::forget(); // one code, one booking

        // Fill a missing date of birth / sex on the patient's profile from the booking.
        if ($user?->isPatient()) {
            $profile = $user->patientProfile()->firstOrNew();
            $profile->date_of_birth ??= $appointment->date_of_birth;
            $profile->gender ??= $appointment->gender;
            if ($profile->isDirty()) {
                $user->patientProfile()->save($profile);
            }
        }

        // Shared screening results, if the patient chose to attach one.
        if ($user?->isPatient() && $request->filled('screening_id') && $request->boolean('share_screening')) {
            \App\Models\SelfScreening::where('user_id', $user->id)->whereKey($request->input('screening_id'))
                ->update(['shared_at' => now()]);
        }

        // Payment step (Settings → Payments & M-Pesa). Guests keep access through a signed link.
        if (BookingFlow::start($appointment)) {
            session(['appointment_id' => $appointment->id]);

            if (BookingFlow::inPortal($appointment)) {
                return redirect()->route('patient.appointments.pay', $appointment->reference)
                    ->with('status', 'Step 2 of 2: complete payment to send your appointment request to the clinic.');
            }

            return redirect(BookingFlow::payUrl($appointment));
        }

        BookingFlow::finalize($appointment);

        if ($user?->isPatient()) {
            return redirect()
                ->route('patient.appointments.show', $appointment)
                ->with('status', "Your request {$appointment->reference} has been sent. We will contact you to confirm the time.");
        }

        return redirect()
            ->route('appointments.thanks')
            ->with('appointment_id', $appointment->id);
    }

    public function thanks(Request $request)
    {
        $appointment = Appointment::with('service')->find(session('appointment_id'));
        session()->forget('appointment_id');

        return view('appointments.thanks', compact('appointment'));
    }

    /** Respect the booking switches in Admin → Settings → Booking & accounts. */
    private function guard(Request $request)
    {
        if (! config('psychoafia.booking.enabled')) {
            return response()->view('appointments.closed');
        }

        $user = $request->user();

        if (! $user && ! config('psychoafia.booking.allow_guest')) {
            return redirect()->guest(route('login'))
                ->with('status', 'Please log in or create a free account to book an appointment.');
        }

        if ($user && EmailVerification::pending($user)) {
            return redirect()->route('verification.notice')
                ->with('status', 'Please activate your account first – check your email for the link.');
        }

        if ($user && ! $user->isPatient()) {
            return redirect()->route($user->dashboardRoute())
                ->with('status', 'Online booking is for patients. Use the admin or doctor panel to manage appointments.');
        }

        return null;
    }
}
