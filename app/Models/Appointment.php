<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Appointment extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'service_id', 'user_id', 'doctor_id', 'full_name', 'phone', 'email', 'date_of_birth', 'gender', 'mode',
        'preferred_date', 'preferred_time', 'overbooked', 'is_first_visit', 'notes',
        'consent_at', 'treatment_consent_at', 'consent_verified_at', 'consent_verified_via', 'treatment_consent_text', 'status', 'confirmed_for', 'admin_notes', 'doctor_notes',
        'cancelled_at', 'cancellation_reason', 'ip_address',
        'meeting_provider', 'meeting_id', 'meeting_join_url', 'meeting_start_url', 'meeting_password', 'meeting_error',
        'remote_location', 'telehealth_consent_at',
        'is_express', 'express_fee', 'triage_level', 'triaged_at', 'clerked_at', 'clerked_by', 'completed_at', 'seen_by',
        'amount_due', 'payment_status', 'payment_method', 'paid_at', 'finalized_at',
    ];

    /** Host links and passwords never go into JSON/array output. */
    protected $hidden = ['meeting_start_url'];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'confirmed_for' => 'datetime',
            'consent_at' => 'datetime',
            'treatment_consent_at' => 'datetime',
            'consent_verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'telehealth_consent_at' => 'datetime',
            'amount_due' => 'decimal:2',
            'paid_at' => 'datetime',
            'finalized_at' => 'datetime',
            'is_first_visit' => 'boolean',
            'overbooked' => 'boolean',
            'is_express' => 'boolean',
            'clerked_at' => 'datetime',
            'date_of_birth' => 'date',
            'checked_in_at' => 'datetime',
            'called_at' => 'datetime',
            'queue_boost' => 'boolean',
            'referral_offer_sent_at' => 'datetime',
            'referral_offer_responded_at' => 'datetime',
            'triaged_at' => 'datetime',
            'triage_level' => 'integer',
            'completed_at' => 'datetime',
            'express_fee' => 'decimal:2',
            'user_id' => 'integer',
            'doctor_id' => 'integer',
            'service_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment) {
            if (blank($appointment->reference)) {
                do {
                    $ref = 'PA-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
                } while (static::where('reference', $ref)->exists());

                $appointment->reference = $ref;
            }
        });
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** The patient account that booked (null for guest bookings). */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The clinician assigned to this appointment. */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function isUpcoming(): bool
    {
        if (in_array($this->status, ['cancelled', 'completed'], true)) {
            return false;
        }

        return $this->confirmed_for
            ? $this->confirmed_for->isFuture()
            : $this->preferred_date->copy()->endOfDay()->isFuture();
    }

    public const PAYMENT_STATUSES = [
        'not_required' => 'No payment needed',
        'pending' => 'Awaiting payment',
        'paid' => 'Paid',
        'cash_due' => 'Pay at clinic',
        'failed' => 'Payment failed',
        'waived' => 'Waived',
    ];

    public function transfers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AppointmentTransfer::class)->latest('id');
    }

    public function clerkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'clerked_by');
    }

    public function seenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seen_by');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function needsPayment(): bool
    {
        return in_array($this->payment_status, ['pending', 'failed'], true) && (float) $this->amount_due > 0;
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst((string) $this->payment_status);
    }

    public function getPaymentClassesAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'cash_due' => 'bg-sky-50 text-sky-800 ring-sky-200',
            'failed' => 'bg-rose-50 text-rose-700 ring-rose-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    }

    public function getAmountLabelAttribute(): ?string
    {
        return $this->amount_due !== null
            ? config('psychoafia.currency', 'KES').' '.number_format((float) $this->amount_due)
            : null;
    }

    /** Booked but not yet paid: the request hasn't been sent to the clinic. */
    public function isDraft(): bool
    {
        return $this->finalized_at === null && $this->status === 'pending';
    }

    /** Most urgent first: triage category (Emergency → Routine; not yet triaged counts as Routine), then Express (VIP). */
    public function scopePriorityFirst(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->orderByRaw('COALESCE(triage_level, 4) ASC')->orderByDesc('is_express');
    }

    public function clinicalRecord(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ClinicalRecord::class);
    }

    public function triages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Triage::class)->latest();
    }

    public function latestTriage(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Triage::class)->latestOfMany();
    }

    public function getTriageNameAttribute(): ?string
    {
        return \App\Support\Clinical::triageName($this->triage_level);
    }

    public function getTriageClassesAttribute(): string
    {
        return \App\Support\Clinical::triageClasses($this->triage_level);
    }

    /** Only requests that have been sent to the clinic (paid, cash chosen, or nothing to pay). */
    public function scopeSubmitted(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNotNull('finalized_at');
    }

    public function isRemote(): bool
    {
        return $this->mode === 'telepsychiatry';
    }

    public function hasMeeting(): bool
    {
        return filled($this->meeting_join_url);
    }

    /**
     * The join button is shown from 30 minutes before until 2 hours after the start time
     * (or always, if no exact time is set yet but a link exists).
     */
    public function canJoinNow(): bool
    {
        if (! $this->isRemote() || ! $this->hasMeeting() || $this->status !== 'confirmed') {
            return false;
        }

        if (! $this->confirmed_for) {
            return true;
        }

        $opensMinutes = (int) config('psychoafia.telepsychiatry.join_opens_minutes', 30);

        return now()->between($this->confirmed_for->copy()->subMinutes($opensMinutes), $this->confirmed_for->copy()->addHours(2));
    }

    /** Patients may cancel pending/confirmed appointments that haven't happened yet. */
    public function canBeCancelledByPatient(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true) && $this->isUpcoming();
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->isDraft()) {
            return 'Awaiting payment';
        }

        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getModeLabelAttribute(): string
    {
        return config('psychoafia.modes')[$this->mode] ?? $this->mode;
    }

    /** Short session name, e.g. "Morning". */
    public function getSessionNameAttribute(): string
    {
        return \App\Services\ClinicSchedule::shortLabel($this->preferred_time);
    }

    public function getTimeLabelAttribute(): string
    {
        return \App\Services\ClinicSchedule::label($this->preferred_time);
    }

    /** Tailwind classes for the status pill. */
    public function getStatusClassesAttribute(): string
    {
        if ($this->isDraft()) {
            return 'bg-orange-50 text-orange-800 ring-orange-200';
        }

        return match ($this->status) {
            'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'confirmed' => 'bg-brand-50 text-brand-800 ring-brand-200',
            'completed' => 'bg-slate-100 text-slate-700 ring-slate-200',
            'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
            default => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
    }

    /** Date of birth from the booking, or the patient's profile. */
    public function dob(): ?\Illuminate\Support\Carbon
    {
        return $this->date_of_birth ?? $this->patient?->patientProfile?->date_of_birth;
    }

    public function sex(): ?string
    {
        return $this->gender ?: $this->patient?->patientProfile?->gender;
    }

    /** Age in whole years on the day of the visit. */
    public function ageYears(): ?int
    {
        $dob = $this->dob();

        return $dob ? (int) $dob->diffInYears($this->visitDate()) : null;
    }

    public function visitDate(): \Illuminate\Support\Carbon
    {
        return ($this->confirmed_for ?? $this->preferred_date ?? now())->copy()->startOfDay();
    }

    /** "7 yrs 3 mo", "18 mo", "34 yrs". */
    public function ageLabel(): ?string
    {
        return \App\Support\ClerkingForms::ageLabel($this->dob(), $this->visitDate());
    }

    public function prescription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Prescription::class)->latestOfMany();
    }

    /** The time the patient was booked for: the confirmed time, or the start of the chosen session. */
    public function bookedAt(): ?\Illuminate\Support\Carbon
    {
        if ($this->confirmed_for) {
            return $this->confirmed_for->copy();
        }
        $session = \App\Services\ClinicSchedule::find($this->preferred_time);

        return $this->preferred_date && $session?->start_time
            ? \Illuminate\Support\Carbon::parse($this->preferred_date->toDateString().' '.$session->start_time)
            : null;
    }

    /** Link to the waiting room – works for guests too (signed). */
    public function waitingRoomUrl(): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('queue.room', $this, now()->addDays(3));
    }
}
