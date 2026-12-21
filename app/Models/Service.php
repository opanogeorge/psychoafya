<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Service extends Model
{
    /** Icons available in resources/views/components/icon.blade.php */
    public const ICONS = [
        'clipboard-check' => 'Clipboard (assessment)',
        'message-circle' => 'Speech bubble (therapy)',
        'heart' => 'Heart (care / recovery)',
        'file-search' => 'Document (specialist report)',
        'video' => 'Video (telepsychiatry)',
        'users' => 'People (family / group)',
        'leaf' => 'Leaf (wellness)',
        'sparkles' => 'Sparkles',
    ];

    protected $fillable = [
        'name', 'slug', 'summary', 'description', 'icon', 'image_path',
        'duration_minutes', 'fee', 'fee_note', 'payment_exempt', 'express_available', 'express_fee', 'offers_telehealth', 'clerking_form', 'clerking_forms', 'consent_text', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'offers_telehealth' => 'boolean',
            'is_active' => 'boolean',
            'duration_minutes' => 'integer',
            'fee' => 'decimal:2',
            'payment_exempt' => 'boolean',
            'clerking_forms' => 'array',
            'express_available' => 'boolean',
            'express_fee' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** Clinic sessions this service is specifically attached to (Admin → Clinic schedule). */
    public function clinicSessions(): BelongsToMany
    {
        return $this->belongsToMany(ClinicSession::class, 'clinic_session_service');
    }

    /** Doctors who offer this service. */
    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'doctor_service');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /** "KES 3,500" or null when no fee is set. */
    public function getFeeLabelAttribute(): ?string
    {
        return $this->fee !== null
            ? config('psychoafia.currency', 'KES').' '.number_format((float) $this->fee, 0)
            : null;
    }

    /** Amount to collect when booking, or null if nothing is payable. */
    /** What the patient pays: the chosen clinician's own fee for this service, otherwise the clinic's fee. */
    public function chargeAtBooking(?int $doctorId = null): ?float
    {
        if ($this->payment_exempt) {
            return null;
        }
        $fee = $doctorId ? \App\Services\DoctorFees::feeFor($doctorId, $this->id) : null;
        $fee ??= $this->fee !== null ? (float) $this->fee : null;

        return $fee !== null && $fee > 0 ? $fee : null;
    }

    /** Extra charge for Express (VIP) on this service, or null if Express isn't offered for it. */
    public function expressCharge(): ?float
    {
        if (! config('psychoafia.express.enabled') || ! $this->express_available) {
            return null;
        }

        if ($this->express_fee !== null) {
            return (float) $this->express_fee;
        }

        $surcharge = (float) config('psychoafia.express.surcharge', 0);

        return config('psychoafia.express.surcharge_type') === 'percent'
            ? round((float) ($this->fee ?? 0) * $surcharge / 100)
            : $surcharge;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** Clerking forms this service offers, the default first (empty = automatic by age). */
    public function formKeys(): array
    {
        $types = \App\Support\ClerkingForms::types();
        $default = $this->clerking_form && $this->clerking_form !== 'auto' ? [$this->clerking_form] : [];

        return array_values(array_filter(array_unique([...$default, ...($this->clerking_forms ?? [])]), fn ($k) => isset($types[$k])));
    }

    public function offersForm(string $key): bool
    {
        return in_array($key, $this->formKeys(), true);
    }

    /** The consent form a patient agrees to when booking this clinic: the clinic's general consent plus any clinic-specific part. */
    public function consentText(): string
    {
        $text = trim((string) config('psychoafia.booking.consent_text'));
        if ($extra = trim((string) $this->consent_text)) {
            $text .= ($text ? "\n\n" : '').'ADDITIONAL CONSENT – '.mb_strtoupper($this->name)."\n\n".$extra;
        }

        return $text;
    }
}
