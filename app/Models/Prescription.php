<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prescription extends Model
{
    protected $fillable = [
        'code', 'clinical_record_id', 'appointment_id', 'prescriber_id', 'items', 'issued_at', 'expires_at', 'status',
        'dispensed_at', 'pharmacist_name', 'pharmacy_name', 'pharmacy_contact', 'pharmacist_reg_no', 'dispense_note', 'dispense_ip',
        'cancelled_by', 'cancel_reason', 'views',
    ];

    protected function casts(): array
    {
        return ['items' => 'array', 'issued_at' => 'datetime', 'expires_at' => 'datetime', 'dispensed_at' => 'datetime'];
    }

    public function record(): BelongsTo { return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id'); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function prescriber(): BelongsTo { return $this->belongsTo(User::class, 'prescriber_id'); }
    public function canceller(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by'); }

    public function isExpired(): bool
    {
        return $this->status === 'valid' && $this->expires_at->isPast();
    }

    public function isValid(): bool
    {
        return $this->status === 'valid' && ! $this->expires_at->isPast();
    }

    /** valid | dispensed | cancelled | expired */
    public function getStateAttribute(): string
    {
        return $this->isExpired() ? 'expired' : $this->status;
    }

    public static function statePill(string $state): array
    {
        return match ($state) {
            'valid' => ['Valid – not yet dispensed', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
            'dispensed' => ['Dispensed – no longer valid', 'bg-slate-100 text-slate-700 ring-slate-500/20'],
            'cancelled' => ['Cancelled by the clinic', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
            default => ['Expired', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
        };
    }

    /** Items a pharmacy may dispense (not already supplied at the clinic). */
    public function dispensableItems(): array
    {
        return array_values(array_filter($this->items ?? [], fn ($i) => empty($i['supplied'])));
    }
}
