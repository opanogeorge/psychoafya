<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalRecord extends Model
{
    protected $fillable = [
        'appointment_id', 'patient_id', 'patient_phone', 'doctor_id', 'form_type', 'extra', 'informant',
        'presenting_complaint', 'history_presenting', 'past_psychiatric', 'past_medical', 'medications', 'allergies',
        'family_history', 'personal_social', 'substance_use', 'forensic_history', 'premorbid_personality',
        'mse', 'risk', 'risk_level', 'physical_exam', 'investigations', 'formulation', 'diagnoses',
        'plan_medication', 'plan_psychological', 'plan_referrals', 'plan_other', 'follow_up_on', 'follow_up_note',
        'signed_at', 'signed_by', 'prescriptions', 'patient_advice', 'plan_sent_at', 'follow_up_notified_at', 'follow_up_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'mse' => 'array',
            'extra' => 'array',
            'risk' => 'array',
            'diagnoses' => 'array',
            'follow_up_on' => 'date',
            'signed_at' => 'datetime',
            'prescriptions' => 'array',
            'plan_sent_at' => 'datetime',
            'follow_up_notified_at' => 'datetime',
            'follow_up_reminded_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function isSigned(): bool
    {
        return $this->signed_at !== null;
    }

    public function primaryDiagnosis(): ?array
    {
        return collect($this->diagnoses ?? [])->firstWhere('type', 'primary') ?? ($this->diagnoses[0] ?? null);
    }

    public function diagnosisSummary(): string
    {
        return collect($this->diagnoses ?? [])
            ->map(fn ($d) => trim(($d['code'] ?? '').' '.($d['name'] ?? '')).(($d['certainty'] ?? '') === 'provisional' ? ' (prov.)' : ''))
            ->filter()
            ->implode('; ');
    }

    public function hasPlan(): bool
    {
        return ! empty($this->prescriptions) || filled($this->patient_advice) || $this->follow_up_on !== null;
    }

    /** Email address to send the plan to. */
    public function patientEmail(): ?string
    {
        $a = $this->appointment;

        return $a?->email ?: $a?->patient?->email;
    }

    public function isChildForm(): bool
    {
        return \App\Support\ClerkingForms::isChildForm($this->form_type);
    }

    /** Forms rendered from a definition (child, forensic…) rather than the fixed adult layout. */
    public function isGenericForm(): bool
    {
        return \App\Support\ClerkingForms::definitions($this->form_type ?? 'adult') !== [];
    }

    public function formName(): string
    {
        return \App\Support\ClerkingForms::types()[$this->form_type ?? 'adult'] ?? ucfirst((string) $this->form_type);
    }

    /** A value from the form-specific answers. */
    public function x(?string $key, $default = null)
    {
        if ($key === null || $key === '') {
            return $default;
        }
        return data_get($this->extra ?? [], $key, $default);
    }
}
