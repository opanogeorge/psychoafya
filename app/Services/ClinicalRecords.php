<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Support\Clinical;
use Illuminate\Support\Collection;

class ClinicalRecords
{
    /** History that rarely changes – carried forward from the patient's last record. */
    public const CARRY_FORWARD = [
        'past_psychiatric', 'past_medical', 'medications', 'allergies', 'family_history',
        'personal_social', 'substance_use', 'forensic_history', 'premorbid_personality',
    ];

    /** Records for the same patient (by account or phone), newest first. */
    public static function forPatient(Appointment $appointment, ?int $exceptId = null, int $limit = 20): Collection
    {
        return ClinicalRecord::with('doctor.doctorProfile', 'appointment.service')
            ->where(fn ($q) => $q->where('patient_phone', $appointment->phone)
                ->when($appointment->user_id, fn ($w) => $w->orWhere('patient_id', $appointment->user_id)))
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->latest()
            ->limit($limit)
            ->get();
    }

    /** The record for this appointment, or a new unsaved one pre-filled from earlier visits and triage. */
    public static function forAppointment(Appointment $appointment): ClinicalRecord
    {
        if ($record = $appointment->clinicalRecord) {
            return $record;
        }

        $record = new ClinicalRecord([
            'appointment_id' => $appointment->id,
            'patient_id' => $appointment->user_id,
            'patient_phone' => $appointment->phone,
            'doctor_id' => $appointment->doctor_id,
            // The form follows the patient's age on the day of the visit.
            'form_type' => \App\Support\ClerkingForms::typeFor($appointment),
        ]);

        $last = self::forPatient($appointment, limit: 1)->first();
        if ($last) {
            foreach (self::CARRY_FORWARD as $field) {
                $record->{$field} = $last->{$field};
            }
            $record->diagnoses = $last->diagnoses;
            // Continuing medicines – edit as needed. Dispensing status is never carried over.
            $record->prescriptions = collect($last->prescriptions ?? [])
                ->map(fn ($r) => \Illuminate\Support\Arr::except($r, ['dispensed', 'dispensed_at', 'stock_note']))
                ->all();
        }

        $triage = $appointment->latestTriage;
        $record->presenting_complaint = $triage?->chief_complaint ?: null;

        // Child form: carry over stable background (birth, development, family) from the last child clerking,
        // and pre-fill vitals from triage.
        if ($record->form_type === 'child') {
            $extra = [];
            if ($last?->form_type === 'child') {
                $extra = \Illuminate\Support\Arr::only($last->extra ?? [], [
                    'hospital_number', 'national_id', 'residence', 'language', 'guardian_name', 'guardian_relationship', 'guardian_phone',
                    'guardian_alt_phone', 'guardian_occupation', 'caregiving', 'pregnancy', 'delivery', 'antenatal', 'gestation', 'birth_weight',
                    'neonatal', 'milestones', 'gross_motor', 'fine_motor', 'speech_language', 'social_communication', 'school', 'school_class',
                    'education_level', 'living', 'family_conditions',
                ]);
                $extra['visit_type'] = 'follow_up';
                $extra['visit_number'] = (string) (((int) ($last->extra['visit_number'] ?? 1)) + 1);
            } else {
                $extra['visit_type'] = 'new';
                $extra['visit_number'] = '1';
            }
            $extra['assessment_date'] = $appointment->visitDate()->toDateString();
            if ($triage) {
                $extra += array_filter([
                    'weight' => $triage->weight_kg, 'height' => $triage->height_cm, 'temperature' => $triage->temperature,
                    'bp' => $triage->bp, 'pulse' => $triage->pulse,
                ]);
            }
            $extra['guardian_phone'] ??= $appointment->phone;
            $record->extra = $extra;
        }

        // General psychiatry form: carry stable background from the last general clerking; vitals from triage.
        if ($record->form_type === 'general') {
            $extra = $last?->form_type === 'general' ? \Illuminate\Support\Arr::only($last->extra ?? [], [
                'marital_status', 'occupation', 'residence', 'religion', 'informant_relationship', 'ward_clinic',
                'previous_admissions', 'admissions_count', 'previous_treatment', 'treatment_response', 'previous_psychotherapy', 'psychotherapy_sessions',
                'ect', 'previous_self_harm', 'previous_hospital_admissions', 'previous_surgeries', 'head_injury', 'seizures', 'chronic_illness',
                'family_structure', 'family_relationship', 'family_psychiatric', 'family_suicide', 'family_substance',
                'birth_complications', 'milestones', 'childhood_illnesses', 'education_level', 'academic_performance',
                'current_occupation', 'previous_occupations', 'relationship_status', 'children', 'previous_arrests',
                'social_relationships', 'coping_style', 'interests', 'predisposing',
            ]) : [];
            $extra['assessment_date'] = $appointment->visitDate()->toDateString();
            $extra['ward_clinic'] ??= $appointment->service?->name;
            if ($triage) {
                $extra += array_filter(['bp' => $triage->bp, 'pulse' => $triage->pulse, 'temperature' => $triage->temperature, 'resp_rate' => $triage->resp_rate, 'spo2' => $triage->spo2]);
            }
            $record->extra = $extra;
        }

        // Psychotherapy: once the initial clerking is done, later visits open the session notes form.
        $follow = \App\Support\ClerkingForms::FOLLOW_ON[$record->form_type] ?? null;
        if ($follow && self::forPatient($appointment, limit: 50)->contains(fn ($r) => in_array($r->form_type, [$record->form_type, $follow], true) && $r->isSigned())) {
            $record->form_type = $follow;
        }

        if ($pre = self::prefill($record->form_type, $appointment)) {
            $record->extra = $pre + ($record->extra ?? []);
        }

        // Forensic form: carry identification and the court case from the last forensic assessment.
        if ($record->form_type === 'forensic') {
            $extra = $last?->form_type === 'forensic' ? \Illuminate\Support\Arr::only($last->extra ?? [], [
                'hospital_number', 'national_id', 'residence', 'occupation', 'marital_status', 'next_of_kin', 'next_of_kin_contact',
                'court', 'court_station', 'case_number', 'judicial_officer', 'referring_officer', 'custody_station',
                'charge', 'offence_date', 'offence_place', 'legal_status', 'developmental', 'education_work', 'designation',
            ]) : [];
            $extra['assessed_at'] = $appointment->visitDate()->format('j M Y').($appointment->confirmed_for ? ', '.$appointment->confirmed_for->format('g:i a') : '');
            $extra['assessment_status'] = 'draft';
            $extra['next_of_kin_contact'] ??= $appointment->phone;
            if ($triage) {
                $extra['vital_signs'] = collect([
                    $triage->bp ? 'BP '.$triage->bp : null, $triage->pulse ? 'P '.$triage->pulse : null,
                    $triage->temperature ? 'T '.$triage->temperature.'°C' : null, $triage->resp_rate ? 'RR '.$triage->resp_rate : null,
                    $triage->spo2 ? 'SpO₂ '.$triage->spo2.'%' : null,
                ])->filter()->implode(', ') ?: null;
            }
            $extra['designation'] ??= $appointment->doctor?->doctorProfile?->specialty;
            $record->extra = $extra;
        }

        return $record;
    }

    /** Starting values for the Mental Health Department forms (screening, psychotherapy, counselling, child 4B). */
    public static function prefill(string $type, Appointment $appointment): array
    {
        if (! in_array($type, ['screening', 'psychotherapy', 'therapy_followup', 'counselling', 'child_4b'], true)) {
            return [];
        }
        $date = $appointment->visitDate()->toDateString();
        $clinician = $appointment->doctor?->display_name;
        $history = self::forPatient($appointment, limit: 100);
        $lastSame = $history->first(fn ($r) => in_array($r->form_type, [$type, ...array_keys(array_filter(\App\Support\ClerkingForms::FOLLOW_ON, fn ($v) => $v === $type)), \App\Support\ClerkingForms::FOLLOW_ON[$type] ?? '__'], true));
        $hospitalNo = $history->map(fn ($r) => $r->x('hospital_number'))->filter()->first();

        $out = match ($type) {
            'screening' => ['screening_date' => $date, 'screening_site' => $appointment->service?->name, 'screened_by' => $clinician,
                'occupation' => $appointment->patient?->patientProfile?->occupation ?? null,
                'location' => trim(($appointment->patient?->patientProfile?->town ?? '').' '.($appointment->patient?->patientProfile?->county ?? '')) ?: null],
            'psychotherapy', 'therapy_followup' => ['session_date' => $date, 'therapist' => $clinician],
            'counselling' => ['session_date' => $date, 'counsellor' => $clinician],
            'child_4b' => ['assessment_date' => $date, 'guardian_phone' => $appointment->phone] + ($lastSame ? \Illuminate\Support\Arr::only($lastSame->extra ?? [], [
                'school_class', 'residence', 'guardian_name', 'guardian_relationship', 'referral_source', 'pregnancy_planned', 'maternal_illness',
                'antenatal_exposure', 'antenatal_other', 'delivery', 'gestation', 'birth_complications', 'birth_weight', 'neonatal', 'milestones',
                'parents_marital', 'primary_caregiver',
            ]) : []),
            default => [],
        };

        if (in_array($type, \App\Support\ClerkingForms::SESSION_FORMS, true)) {
            $family = $type === 'counselling' ? ['counselling'] : ['psychotherapy', 'therapy_followup'];
            $out['session_number'] = (string) ($history->filter(fn ($r) => in_array($r->form_type, $family, true) && $r->isSigned())->count() + 1);
        }
        if ($hospitalNo) {
            $out['hospital_number'] = $hospitalNo;
        }

        return array_filter($out, fn ($v) => $v !== null && $v !== '');
    }

    public static function rules(bool $signing): array
    {
        $text = ['nullable', 'string', 'max:10000'];
        $rules = [
            'informant' => ['nullable', 'string', 'max:255'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'mse' => ['nullable', 'array'],
            'mse.*' => ['nullable', 'string', 'max:3000'],
            'risk' => ['nullable', 'array'],
            'risk.*' => ['nullable', 'string', 'max:3000'],
            'risk_level' => ['nullable', 'in:'.implode(',', array_keys(Clinical::RISK_LEVELS))],
            'physical_exam' => $text,
            'investigations' => $text,
            'formulation' => $text,
            'diagnoses' => ['nullable', 'array', 'max:10'],
            'diagnoses.*.code' => ['nullable', 'string', 'max:20'],
            'diagnoses.*.name' => ['nullable', 'string', 'max:255'],
            'diagnoses.*.type' => ['nullable', 'in:primary,secondary'],
            'diagnoses.*.certainty' => ['nullable', 'in:'.implode(',', array_keys(Clinical::CERTAINTY))],
            'plan_medication' => $text,
            'plan_psychological' => $text,
            'plan_referrals' => $text,
            'plan_other' => $text,
            'follow_up_on' => ['nullable', 'date'],
            'follow_up_note' => ['nullable', 'string', 'max:255'],
            'patient_advice' => $text,
            'prescriptions' => ['nullable', 'array', 'max:20'],
            'prescriptions.*.drug' => ['required', 'string', 'max:150'],
            'prescriptions.*.dose' => ['nullable', 'string', 'max:60'],
            'prescriptions.*.route' => ['nullable', 'in:'.implode(',', array_keys(Clinical::ROUTES))],
            'prescriptions.*.frequency' => ['nullable', 'in:'.implode(',', array_keys(Clinical::FREQUENCIES))],
            'prescriptions.*.duration' => ['nullable', 'string', 'max:60'],
            'prescriptions.*.instructions' => ['nullable', 'string', 'max:255'],
            'prescriptions.*.medicine_id' => ['nullable', 'integer', 'exists:medicines,id'],
            'prescriptions.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'prescriptions.*.dispense' => ['nullable', 'boolean'],
        ];
        foreach (array_keys(Clinical::HISTORY) as $field) {
            $rules[$field] ??= $text;
        }

        if ($signing) {
            $rules['presenting_complaint'] = ['required', 'string', 'max:10000'];
            $rules['risk_level'] = ['required', 'in:'.implode(',', array_keys(Clinical::RISK_LEVELS))];
            $rules['diagnoses'] = ['required', 'array', 'min:1', 'max:10'];
        }

        return $rules;
    }

    /** Drop empty diagnosis rows and make sure exactly one is primary. */
    public static function cleanDiagnoses(?array $rows): array
    {
        $rows = collect($rows ?? [])
            ->map(fn ($d) => [
                'code' => trim((string) ($d['code'] ?? '')),
                'name' => trim((string) ($d['name'] ?? '')),
                'type' => ($d['type'] ?? '') === 'primary' ? 'primary' : 'secondary',
                'certainty' => array_key_exists($d['certainty'] ?? '', Clinical::CERTAINTY) ? $d['certainty'] : 'provisional',
            ])
            ->filter(fn ($d) => $d['code'] !== '' || $d['name'] !== '')
            ->values();

        // Fill a missing name from the ICD list.
        $icd = collect(Clinical::ICD11)->mapWithKeys(fn ($r) => [strtoupper($r[0]) => $r[1]]);
        $rows = $rows->map(function ($d) use ($icd) {
            if ($d['name'] === '' && $icd->has(strtoupper($d['code']))) {
                $d['name'] = $icd[strtoupper($d['code'])];
            }

            return $d;
        });

        $primary = $rows->search(fn ($d) => $d['type'] === 'primary');
        $primary = $primary === false ? 0 : $primary;

        return $rows->map(fn ($d, $i) => array_merge($d, ['type' => $i === $primary ? 'primary' : 'secondary']))->all();
    }

    /** Drop empty prescription rows and tidy the stock fields. */
    public static function cleanPrescriptions(?array $rows): array
    {
        return collect($rows ?? [])
            ->map(function ($r) {
                $row = collect(['drug', 'dose', 'route', 'frequency', 'duration', 'instructions'])
                    ->mapWithKeys(fn ($k) => [$k => trim((string) ($r[$k] ?? ''))])->all();
                $row['medicine_id'] = filled($r['medicine_id'] ?? null) ? (int) $r['medicine_id'] : null;
                $row['quantity'] = filled($r['quantity'] ?? null) ? (int) $r['quantity'] : null;
                $row['dispense'] = $row['medicine_id'] && ! empty($r['dispense']);
                if ($row['medicine_id'] && ($m = \App\Models\Medicine::find($row['medicine_id']))) {
                    $row['unit'] = $m->unit_label;
                }

                return $row;
            })
            ->filter(fn ($r) => $r['drug'] !== '')
            ->values()
            ->all();
    }
}
