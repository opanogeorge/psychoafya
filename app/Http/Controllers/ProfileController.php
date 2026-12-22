<?php

namespace App\Http\Controllers;

use App\Models\DoctorProfile;
use App\Models\PatientProfile;
use App\Models\Service;
use App\Services\EmailVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load('doctorProfile', 'patientProfile', 'services');

        return view('profile.edit', [
            'user' => $user,
            'services' => $user->isDoctor() ? Service::active()->ordered()->get(['id', 'name']) : collect(),
            'genders' => PatientProfile::GENDERS,
            'titles' => DoctorProfile::TITLES,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($user->isPatient()) {
            $rules += [
                'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
                'gender' => ['nullable', Rule::in(PatientProfile::GENDERS)],
                'address' => ['nullable', 'string', 'max:255'],
                'county' => ['nullable', Rule::in(\App\Support\Counties::ALL)],
                'town' => ['nullable', 'string', 'max:80'],
                'emergency_contact_name' => ['nullable', 'string', 'max:120'],
                'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
                'emergency_contact_relationship' => ['nullable', 'string', 'max:60'],
                'insurance_provider' => ['nullable', 'string', 'max:120'],
            ];
        }

        if ($user->isDoctor()) {
            $rules += [
                'title' => ['required', Rule::in(DoctorProfile::TITLES)],
                'specialty' => ['required', 'string', 'max:120'],
                'qualifications' => ['nullable', 'string', 'max:200'],
                'registration_number' => ['nullable', 'string', 'max:60'],
                'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
                'languages' => ['nullable', 'string', 'max:150'],
                'bio' => ['nullable', 'string', 'max:3000'],
                'offers_telehealth' => ['nullable', 'boolean'],
                'services' => ['nullable', 'array'],
                'services.*' => ['integer', Rule::exists('services', 'id')],
            ];
        }

        $data = $request->validate($rules, [
            'phone.regex' => 'Please enter a valid phone number.',
        ]);

        DB::transaction(function () use ($request, $user, $data) {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            if ($user->isDirty('email') && EmailVerification::required($user)) {
                $user->email_verified_at = null;
            }

            if ($request->hasFile('avatar')) {
                if ($user->avatar_path) {
                    Storage::disk('public')->delete($user->avatar_path);
                }
                $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
            }

            $user->save();

            if ($user->isPatient()) {
                $user->patientProfile()->updateOrCreate([], collect($data)->only([
                    'date_of_birth', 'gender', 'address', 'county', 'town', 'emergency_contact_name',
                    'emergency_contact_phone', 'emergency_contact_relationship', 'insurance_provider',
                ])->all());
            }

            if ($user->isDoctor()) {
                $user->doctorProfile()->updateOrCreate([], collect($data)->only([
                    'title', 'specialty', 'qualifications', 'registration_number',
                    'years_experience', 'languages', 'bio',
                ])->all() + ['offers_telehealth' => $request->boolean('offers_telehealth')]);

                // Services and fees are managed under Clinician portal → Profile & fees (keeps each fee).
            }
        });

        if (EmailVerification::pending($user)) {
            EmailVerification::send($user);

            return redirect()->route('verification.notice')
                ->with('status', "Profile saved. Please confirm your new email address – we’ve sent a link to {$user->email}.");
        }

        return back()->with('status', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request)
    {
        $request->validateWithBag('password', [
            // Accounts linked to Google may never have had a password of their own.
            'current_password' => [$request->user()->google_id ? 'nullable' : 'required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => Hash::make($request->password)]);

        return back()->with('status', 'Your password has been changed.');
    }

    public function removeAvatar(Request $request)
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return back()->with('status', 'Profile photo removed.');
    }
}
