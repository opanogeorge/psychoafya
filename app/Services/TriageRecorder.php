<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Triage;
use App\Models\User;
use App\Support\Clinical;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Records a triage (vitals + urgency) and keeps the appointment's priority in step. */
class TriageRecorder
{
    public static function rules(): array
    {
        return [
            'level' => ['required', 'integer', Rule::in(array_keys(Clinical::TRIAGE))],
            'chief_complaint' => ['nullable', 'string', 'max:500'],
            'bp_systolic' => ['nullable', 'integer', 'between:50,300', 'required_with:bp_diastolic'],
            'bp_diastolic' => ['nullable', 'integer', 'between:20,200', 'required_with:bp_systolic'],
            'pulse' => ['nullable', 'integer', 'between:20,250'],
            'temperature' => ['nullable', 'numeric', 'between:30,45'],
            'resp_rate' => ['nullable', 'integer', 'between:4,80'],
            'spo2' => ['nullable', 'integer', 'between:50,100'],
            'weight_kg' => ['nullable', 'numeric', 'between:1,400'],
            'height_cm' => ['nullable', 'numeric', 'between:30,250'],
            'blood_sugar' => ['nullable', 'numeric', 'between:0.5,60'],
            'flags' => ['nullable', 'array'],
            'flags.*' => ['string', Rule::in(array_keys(Clinical::TRIAGE_FLAGS))],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public static function messages(): array
    {
        return [
            'level.required' => 'Choose a triage category.',
            'bp_systolic.required_with' => 'Enter both blood pressure numbers.',
            'bp_diastolic.required_with' => 'Enter both blood pressure numbers.',
        ];
    }

    /** @return array{0: Triage, 1: ?string} the triage and a note if the category was raised for safety */
    public static function record(Request $request, Appointment $appointment, User $by): array
    {
        $data = $request->validate(self::rules(), self::messages());

        // Safety: some flags can't be triaged below a certain urgency.
        $note = null;
        $level = (int) $data['level'];
        foreach ($data['flags'] ?? [] as $flag) {
            $max = Clinical::FLAG_MAX_LEVEL[$flag] ?? null;
            if ($max && $level > $max) {
                $level = $max;
                $note = 'Category raised to '.Clinical::triageName($level).' because of: '.Clinical::TRIAGE_FLAGS[$flag].'.';
            }
        }
        $data['level'] = $level;
        $data['flags'] = array_values($data['flags'] ?? []);

        $triage = $appointment->triages()->create($data + ['triaged_by' => $by->id]);

        $previous = $appointment->triage_level;
        $appointment->forceFill(['triage_level' => $level, 'triaged_at' => now(), 'checked_in_at' => $appointment->checked_in_at ?? now()])->save();

        // Emergency / Urgent: alert the clinician and the clinic (only when newly raised).
        if ($level <= 2 && ($previous === null || $previous > $level)) {
            rescue(fn () => Notifier::triageAlert($appointment, $triage->load('nurse')), null, true);
        }

        return [$triage, $note];
    }
}
