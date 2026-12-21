<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service_id' => ['nullable', Rule::exists('services', 'id')->where('is_active', true)],
            'doctor_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'doctor')->where('status', 'active'), function ($attr, $value, $fail) {
                if ($value && ! User::whereKey($value)->licensed()->exists()) {
                    $fail('This clinician isn’t taking bookings at the moment. Please choose another clinician or “Any available clinician”.');
                }
            }],
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'gender' => ['nullable', Rule::in(\App\Models\PatientProfile::GENDERS)],
            'mode' => ['required', Rule::in($this->allowedModes())],
            'remote_location' => [
                Rule::requiredIf(fn () => $this->input('mode') === 'telepsychiatry' && config('psychoafia.telepsychiatry.require_location')),
                'nullable', 'string', 'max:200',
            ],
            // Only needed for video bookings ("accepted" on its own would also block in-person bookings).
            'telehealth_consent' => ['accepted_if:mode,telepsychiatry'],
            'preferred_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addDays((int) config('psychoafia.booking.max_days_ahead', 180))->toDateString()],
            'preferred_time' => ['required', Rule::in(\App\Services\ClinicSchedule::keys())],
            'is_first_visit' => ['nullable', 'boolean'],
            'is_express' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'treatment_consent' => ['accepted'],
            'consent_code' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid phone number, e.g. 0712 345 678.',
            'preferred_date.after_or_equal' => 'Please choose today or a future date.',
            'preferred_date.before_or_equal' => 'That date is too far ahead. Please choose a date within the next '.config('psychoafia.booking.max_days_ahead', 180).' days.',
            'consent.accepted' => 'Please confirm you agree to us storing your details to arrange your appointment.',
            'mode.in' => 'Video consultations are not available at the moment. Please choose an in-person visit or call us.',
            'remote_location.required' => 'Please tell us where you will be during the video session (e.g. town and area). We only use this in an emergency.',
            'telehealth_consent.accepted_if' => 'Please confirm you agree to have your consultation by video.',
            'treatment_consent.accepted' => 'Please tick that you consent to assessment and treatment.',
        ];
    }

    /** Video requests: the chosen service and clinician must offer video. */
    public function after(): array
    {
        return [
            // Consent to treatment must be confirmed with the code sent by SMS / email.
            function (Validator $validator) {
                if (! \App\Services\ConsentOtp::enabled() || ! $this->boolean('treatment_consent') || $validator->errors()->has('phone')) {
                    return;
                }
                if (\App\Services\ConsentOtp::verifiedFor($this->input('phone'))) {
                    return;
                }
                if ($this->filled('consent_code')) {
                    $r = \App\Services\ConsentOtp::verify((string) $this->input('consent_code'), (string) $this->input('phone'));
                    if ($r['ok']) {
                        return;
                    }
                    $validator->errors()->add('consent_code', $r['message']);

                    return;
                }
                $validator->errors()->add('consent_code', 'Please confirm your consent with the 6-digit code we send to your phone and email (tap “Send code”).');
            },
            // Clinic days, sessions and capacity (Admin → Clinic schedule).
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['preferred_date', 'preferred_time', 'mode'])) {
                    return;
                }

                $check = \App\Services\ClinicSchedule::check(
                    (string) $this->input('preferred_date'),
                    (string) $this->input('preferred_time'),
                    (string) $this->input('mode'),
                    null,
                    $this->filled('service_id') ? (int) $this->input('service_id') : null,
                    $this->filled('doctor_id') ? (int) $this->input('doctor_id') : null,
                    $this->boolean('is_express'),
                );

                if (! $check['ok']) {
                    $validator->errors()->add('preferred_time', $check['message']);
                }
            },
            // The chosen clinician must be attached to the chosen service (Admin → Doctors → Services).
            function (Validator $validator) {
                if (! $this->filled('doctor_id') || ! $this->filled('service_id') || $validator->errors()->has('doctor_id')) {
                    return;
                }

                $offers = User::whereKey($this->input('doctor_id'))
                    ->whereHas('services', fn ($q) => $q->whereKey($this->input('service_id')))
                    ->exists();

                if (! $offers) {
                    $validator->errors()->add('doctor_id', 'This clinician doesn’t offer the service you chose. Please pick another clinician, or “Any available clinician”.');

                    return;
                }

                // The clinician's own visit format for this service (Profile & fees).
                $format = \App\Services\DoctorFees::formatFor((int) $this->input('doctor_id'), (int) $this->input('service_id'));
                if (! \App\Services\DoctorFees::allowsMode($format, (string) $this->input('mode'))) {
                    $validator->errors()->add('doctor_id', 'This clinician sees patients for this service '.($format === 'online' ? 'by video only' : 'in person only').'. Change the type of visit, or choose “Any available clinician”.');
                }
            },
            function (Validator $validator) {
                if ($this->boolean('is_express')) {
                    if (! config('psychoafia.express.enabled')) {
                        $validator->errors()->add('is_express', config('psychoafia.express.name', 'Express').' is not available at the moment.');
                    } elseif ($this->filled('service_id') && ! Service::find($this->input('service_id'))?->express_available) {
                        $validator->errors()->add('is_express', config('psychoafia.express.name', 'Express').' is not offered for this service.');
                    }
                }
            },
            function (Validator $validator) {
                if ($this->input('mode') !== 'telepsychiatry') {
                    return;
                }

                if ($this->filled('service_id') && ! Service::whereKey($this->input('service_id'))->where('offers_telehealth', true)->exists()) {
                    $validator->errors()->add('service_id', 'This service is only offered in person. Choose “In person”, or pick a service available by video.');
                }

                if ($this->filled('doctor_id')) {
                    $doctor = User::with('doctorProfile')->find($this->input('doctor_id'));
                    if ($doctor && ! $doctor->doctorProfile?->offers_telehealth) {
                        $validator->errors()->add('doctor_id', 'This clinician does not offer video consultations. Choose another clinician or “Any available”.');
                    }
                }
            },
        ];
    }

    private function allowedModes(): array
    {
        $modes = array_keys(config('psychoafia.modes'));

        return config('psychoafia.telepsychiatry.enabled')
            ? $modes
            : array_values(array_diff($modes, ['telepsychiatry']));
    }

    public function attributes(): array
    {
        return [
            'service_id' => 'service',
            'doctor_id' => 'clinician',
            'full_name' => 'full name',
            'date_of_birth' => 'date of birth',
            'preferred_date' => 'preferred date',
            'preferred_time' => 'session',
        ];
    }
}
