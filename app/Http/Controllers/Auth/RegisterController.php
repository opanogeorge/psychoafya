<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PatientProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\EmailVerification;
use App\Services\Notifier;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    /* ---------------- Patients ---------------- */

    public function showPatient()
    {
        abort_unless(config('psychoafia.registration.patients_open'), 404);

        return view('auth.register', ['genders' => PatientProfile::GENDERS]);
    }

    public function storePatient(Request $request)
    {
        abort_unless(config('psychoafia.registration.patients_open'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'gender' => ['nullable', Rule::in(PatientProfile::GENDERS)],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Please enter a valid phone number, e.g. 0712 345 678.',
            'consent.accepted' => 'Please agree to the privacy notice to create an account.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);
            $user->role = 'patient';
            $user->status = 'active';
            $user->save();

            $user->patientProfile()->create([
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if (EmailVerification::required($user)) {
            EmailVerification::send($user);

            return redirect()->route('verification.notice')
                ->with('status', "Account created. We’ve emailed an activation link to {$user->email}.");
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()->route('patient.dashboard')
            ->with('status', 'Welcome, '.$user->name.'! Your account is ready. You can now book and track appointments.');
    }

    /* ---------------- Doctors ---------------- */

    public function showDoctor()
    {
        abort_unless(config('psychoafia.registration.doctors_open'), 404);

        return view('auth.register-doctor', [
            'services' => Service::active()->ordered()->get(['id', 'name']),
        ]);
    }

    public function storeDoctor(Request $request)
    {
        abort_unless(config('psychoafia.registration.doctors_open'), 404);

        $licenseOn = config('psychoafia.licenses.enabled') && config('psychoafia.licenses.required_at_signup');
        $licenseRules = $licenseOn ? ['license_file' => \App\Services\LicenseTracker::fileRules()] + \App\Services\LicenseTracker::dateRules() : [];

        $data = $request->validate($licenseRules + [
            'title' => ['required', Rule::in(\App\Models\DoctorProfile::TITLES)],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'specialty' => ['required', 'string', 'max:120'],
            'qualifications' => ['required', 'string', 'max:200'],
            'registration_number' => ['required', 'string', 'max:60'],
            'services' => ['nullable', 'array'],
            'services.*' => ['integer', Rule::exists('services', 'id')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'declaration' => ['accepted'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'declaration.accepted' => 'Please confirm the information is accurate.',
        ] + \App\Services\LicenseTracker::messages());

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);
            $user->role = 'doctor';
            $user->status = 'pending';   // an admin must approve before they can sign in
            $user->save();

            $user->doctorProfile()->create([
                'title' => $data['title'],
                'specialty' => $data['specialty'],
                'qualifications' => $data['qualifications'],
                'registration_number' => $data['registration_number'],
                'is_public' => false,      // admin decides when to show on the website
            ]);

            $user->services()->sync($data['services'] ?? []);

            return $user;
        });

        if ($licenseOn) {
            \App\Services\LicenseTracker::submit($user, $request->file('license_file'), $data, $user, \App\Http\Controllers\LicenseReaderController::readingFrom($request));
        }

        $mustVerify = EmailVerification::required($user);
        if ($mustVerify) {
            EmailVerification::send($user);
        } else {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Notifier::staff(
            'New clinician registration awaiting approval',
            "{$user->name} ({$user->email}) has registered as a clinician.\nSpecialty: {$data['specialty']}\nRegistration no.: {$data['registration_number']}".($licenseOn ? "\nLicence: {$data['license_issued_on']} to {$data['license_expires_on']} (copy attached on their profile)" : '')."\n\nPlease verify their registration and licence before approving.",
            actionUrl: route('admin.doctors.edit', $user),
        );

        $steps = $licenseOn
            ? 'The clinic will then (1) approve your account and (2) verify your practising licence – you can start working once both are done.'
            : 'The clinic will then verify your details and activate your account.';

        return redirect()->route('login')->with('status', $mustVerify
            ? "Thank you for registering. Please confirm your email using the link we sent to {$user->email}. {$steps}"
            : "Thank you for registering. {$steps} You will be able to sign in once your account is approved.");
    }
}
