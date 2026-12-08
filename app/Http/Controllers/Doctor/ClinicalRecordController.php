<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Services\ClinicalRecords;
use App\Services\TreatmentPlan;
use App\Support\ClerkingForms;
use App\Services\TriageRecorder;
use App\Support\Clinical;
use Illuminate\Http\Request;

class ClinicalRecordController extends Controller
{
    /** The clerking sheet for an appointment assigned to this clinician. */
    public function edit(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);

        $appointment->load('service', 'patient.patientProfile', 'latestTriage.nurse', 'clinicalRecord.signer');
        $record = ClinicalRecords::forAppointment($appointment);
        if (! $record->exists && ($chosen = $request->session()->get('clerking_form.'.$appointment->id))) {
            $record->form_type = $chosen;
            if ($chosen === 'child' && empty($record->extra)) {
                $record->extra = ['visit_type' => 'new', 'assessment_date' => $appointment->visitDate()->toDateString()];
            }
            if ($chosen === 'general' && empty($record->extra)) {
                $record->extra = ['assessment_date' => $appointment->visitDate()->toDateString(), 'ward_clinic' => $appointment->service?->name];
            }
            if (empty($record->extra) && ($pre = ClinicalRecords::prefill($chosen, $appointment))) {
                $record->extra = $pre;
            }
            if ($chosen === 'forensic' && empty($record->extra)) {
                $record->extra = ['assessment_status' => 'draft', 'assessed_at' => $appointment->visitDate()->format('j M Y'), 'designation' => $appointment->doctor?->doctorProfile?->specialty];
            }
        }
        $previous = ClinicalRecords::forPatient($appointment, $record->id);

        return view('doctor.clerking.edit', compact('appointment', 'record', 'previous'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);

        $record = ClinicalRecords::forAppointment($appointment);
        if ($record->isSigned()) {
            return back()->with('error', 'This record has been signed and can no longer be changed. Add anything new under “Further notes” on the appointment.');
        }

        $signing = $request->input('action') === 'sign';
        $request->merge([
            'diagnoses' => ClinicalRecords::cleanDiagnoses($request->input('diagnoses')),
            'prescriptions' => ClinicalRecords::cleanPrescriptions($request->input('prescriptions')),
        ]);

        // Which form: the doctor may switch while the record is still a draft.
        $formType = array_key_exists((string) $request->input('form_type'), ClerkingForms::types()) ? $request->input('form_type') : ($record->form_type ?: 'adult');

        // Record a missing date of birth / sex given on the clerking page.
        $this->saveDemographics($request, $appointment);

        $messages = [
            'presenting_complaint.required' => 'Write the presenting complaint before signing.',
            'risk_level.required' => 'Choose the overall risk level before signing.',
            'diagnoses.required' => 'Add at least one diagnosis (it can be provisional) before signing.',
            'diagnoses.min' => 'Add at least one diagnosis (it can be provisional) before signing.',
            'prescriptions.*.drug.required' => 'Each medicine needs a name.',
        ];

        if ($formType === 'adult') {
            $data = $request->validate(ClinicalRecords::rules($signing), $messages);
            $data['mse'] = array_filter($data['mse'] ?? [], fn ($v) => filled($v));
            $data['risk'] = array_filter($data['risk'] ?? [], fn ($v) => filled($v));
            $data['extra'] = null;
        } else {
            // Generic form: shared parts (diagnosis, prescriptions, plan) validated as usual,
            // the form's own answers normalised against its definition.
            $shared = \Illuminate\Support\Arr::only(ClinicalRecords::rules($signing), [
                'diagnoses', 'diagnoses.*.code', 'diagnoses.*.name', 'diagnoses.*.type', 'diagnoses.*.certainty',
                'prescriptions', 'prescriptions.*.drug', 'prescriptions.*.dose', 'prescriptions.*.route', 'prescriptions.*.frequency',
                'prescriptions.*.duration', 'prescriptions.*.instructions', 'prescriptions.*.medicine_id', 'prescriptions.*.quantity', 'prescriptions.*.dispense',
                'plan_medication', 'plan_psychological', 'plan_referrals', 'plan_other', 'patient_advice', 'follow_up_on', 'follow_up_note',
            ]) + ['presenting_complaint' => $signing && ClerkingForms::mapsColumn($formType, 'presenting_complaint') ? ['required', 'string', 'max:10000'] : ['nullable', 'string', 'max:10000'], 'extra' => ['nullable', 'array']];
            // A custom form without a diagnosis block can be signed without one.
            if (! ClerkingForms::hasComponent($formType, 'diagnosis')) {
                $shared['diagnoses'] = ['nullable', 'array', 'max:10'];
            }
            $data = \Illuminate\Support\Arr::except($request->validate($shared, $messages), ['extra']);

            [$cols, $extra] = ClerkingForms::clean($formType, $request->all());
            $data = array_merge($data, $cols, ['extra' => $extra, 'risk' => null]);

            if ($signing && ($errors = ClerkingForms::signingErrors($formType, $cols, $extra))) {
                throw \Illuminate\Validation\ValidationException::withMessages($errors);
            }
        }

        $data['form_type'] = $formType;
        $data['doctor_id'] = $request->user()->id;

        if ($signing) {
            $data['signed_at'] = now();
            $data['signed_by'] = $request->user()->id;
        }

        $record->fill($data)->save();

        // Workload: a signed clerking counts as "clerked".
        if ($signing && ! $appointment->clerked_at) {
            $appointment->forceFill(['clerked_at' => now(), 'clerked_by' => $request->user()->id])->save();
        }

        $message = $signing ? 'Clerking signed and saved. The patient is counted as clerked.' : 'Draft saved.';

        // Withdraw prescribed medicines from clinic stock (only those with enough stock).
        if ($signing && ! empty($record->prescriptions)) {
            $stock = \App\Services\Inventory::dispense($record, $request->user());
            if ($stock['given']) {
                $message .= ' '.$stock['given'].' '.\Illuminate\Support\Str::plural('medicine', $stock['given']).' given from clinic stock.';
            }
            if ($stock['not_given']) {
                $message .= ' '.$stock['not_given'].' not in stock (or not enough) – printed for the patient to buy; stock unchanged.';
            }
        }

        // One-time prescription for anything to be bought at an outside pharmacy.
        if ($signing && ($rx = \App\Services\Prescriptions::issue($record->fresh(), $request->user()))) {
            $message .= ' One-time prescription '.$rx->code.' issued.';
            if (\App\Services\PartnerPharmacies::enabled() && $rx->dispensableItems() && \App\Models\PartnerPharmacy::approved()->exists()) {
                $sendRx = $rx; // go straight on to choosing a pharmacy near the patient
            }
        }

        // Email the medication plan and follow-up date to the patient on signing.
        if ($signing && $request->boolean('send_plan') && $record->hasPlan()) {
            [, $sendNote] = TreatmentPlan::send($record->fresh(['appointment.patient', 'doctor']));
            $message .= ' '.$sendNote;
        }

        if (! empty($sendRx)) {
            return redirect()->route('rx.send', $sendRx)->with('status', $message.' Now choose a pharmacy near the patient – or go back if they will buy elsewhere.');
        }

        return redirect()
            ->route('doctor.clerking.edit', $appointment)
            ->with('status', $message);
    }

    /** Tick the forms this clinic (the appointment's service) uses, from the clerking screen. */
    public function clinicForms(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);
        $service = $appointment->service;
        abort_unless($service && (config('psychoafia.clinical.doctors_set_clinic_forms', true) || $request->user()->can('services.manage')), 403);

        $types = array_keys(ClerkingForms::types());
        $data = $request->validate([
            'clinic_forms' => ['nullable', 'array', 'max:20'],
            'clinic_forms.*' => [\Illuminate\Validation\Rule::in($types)],
            'clinic_default' => ['required', \Illuminate\Validation\Rule::in([...$types, 'auto'])],
        ]);

        $forms = array_values(array_unique($data['clinic_forms'] ?? []));
        $default = $data['clinic_default'];
        if ($default !== 'auto' && ! in_array($default, $forms, true)) {
            array_unshift($forms, $default);
        }
        if ($default === 'auto' && count($forms) === 1) {
            $default = $forms[0];
        }
        $service->update(['clerking_form' => $default, 'clerking_forms' => $forms]);

        $names = collect($forms)->map(fn ($k) => ClerkingForms::style($k)[0])->implode(', ');

        return back()->with('status', $service->name.' now uses: '.($names ?: 'automatic form by age').($default !== 'auto' ? ' (opens with '.ClerkingForms::style($default)[0].')' : '').'.');
    }

    /** Switch a draft to another form (e.g. the patient's age was wrong or unknown). */
    public function switchForm(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);
        // A form button (service's forms) wins over the "other form" dropdown.
        if (! $request->filled('form_type') && $request->filled('form_type_other')) {
            $request->merge(['form_type' => $request->input('form_type_other')]);
        }
        $data = $request->validate(['form_type' => ['required', \Illuminate\Validation\Rule::in(array_keys(ClerkingForms::types()))]]);
        $record = ClinicalRecords::forAppointment($appointment);
        abort_if($record->isSigned(), 403);

        if ($record->exists) {
            $record->update(['form_type' => $data['form_type']]);
        } else {
            $request->session()->put('clerking_form.'.$appointment->id, $data['form_type']);
        }

        return redirect()->route('doctor.clerking.edit', $appointment)->with('status', 'Switched to the '.strtolower(ClerkingForms::types()[$data['form_type']] ?? $data['form_type']).' form.');
    }

    /** Date of birth / sex entered on the clerking page fills gaps on the booking and the patient's profile. */
    private function saveDemographics(Request $request, Appointment $appointment): void
    {
        $data = $request->validate([
            'patient_dob' => ['nullable', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'patient_gender' => ['nullable', \Illuminate\Validation\Rule::in(\App\Models\PatientProfile::GENDERS)],
        ]);
        $changes = array_filter(['date_of_birth' => $data['patient_dob'] ?? null, 'gender' => $data['patient_gender'] ?? null]);
        if (! $changes) {
            return;
        }
        $appointment->forceFill($changes)->save();
        if ($appointment->patient) {
            $profile = $appointment->patient->patientProfile()->firstOrNew();
            foreach ($changes as $k => $v) {
                $profile->{$k} ??= $v;
            }
            $appointment->patient->patientProfile()->save($profile);
        }
    }

    /** Read-only view of any record belonging to one of this clinician's patients. */
    public function show(Request $request, ClinicalRecord $record)
    {
        $record->load('appointment.service', 'appointment.latestTriage.nurse', 'doctor.doctorProfile', 'signer');
        $appointment = $record->appointment;

        $treats = Appointment::where('doctor_id', $request->user()->id)
            ->where(fn ($q) => $q->where('phone', $record->patient_phone)
                ->when($record->patient_id, fn ($w) => $w->orWhere('user_id', $record->patient_id)))
            ->exists();
        abort_unless($treats, 404);

        return view('clinical.record', [
            'record' => $record,
            'appointment' => $appointment,
            'back' => route('doctor.appointments.show', $appointment),
            'editUrl' => (int) $appointment->doctor_id === (int) $request->user()->id && ! $record->isSigned()
                ? route('doctor.clerking.edit', $appointment) : null,
        ]);
    }

    /** Printable medication plan for the patient. */
    public function plan(Request $request, ClinicalRecord $record)
    {
        abort_unless((int) $record->appointment?->doctor_id === (int) $request->user()->id || (int) $record->doctor_id === (int) $request->user()->id, 404);

        return view('clinical.plan', [
            'record' => $record->load('appointment.service', 'appointment.patient.patientProfile', 'doctor.doctorProfile'),
            'back' => route('doctor.clerking.edit', $record->appointment_id),
            'sendUrl' => $record->isSigned() ? route('doctor.records.plan.send', $record) : null,
        ]);
    }

    public function sendPlan(Request $request, ClinicalRecord $record)
    {
        abort_unless((int) $record->appointment?->doctor_id === (int) $request->user()->id || (int) $record->doctor_id === (int) $request->user()->id, 404);
        abort_unless($record->isSigned(), 403, 'Sign the clerking before sending the plan.');

        [$ok, $note] = TreatmentPlan::send($record);

        return back()->with($ok ? 'status' : 'error', $note);
    }

    /** Doctors can triage their own patients too. */
    public function triage(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);
        $appointment->load('service', 'triages.nurse', 'patient.patientProfile');

        return view('clinical.triage', [
            'appointment' => $appointment,
            'action' => route('doctor.triage.store', $appointment),
            'back' => route('doctor.appointments.show', $appointment),
        ]);
    }

    public function storeTriage(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);
        [$triage, $note] = TriageRecorder::record($request, $appointment, $request->user());

        return redirect()->route('doctor.appointments.show', $appointment)
            ->with('status', trim('Triage saved: '.Clinical::triageName($triage->level).'. '.$note));
    }

    private function mine(Request $request, Appointment $appointment): void
    {
        abort_unless((int) $appointment->doctor_id === (int) $request->user()->id, 404);
    }
}
