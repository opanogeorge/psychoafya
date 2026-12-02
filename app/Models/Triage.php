<?php

namespace App\Models;

use App\Support\Clinical;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Triage extends Model
{
    protected $fillable = [
        'appointment_id', 'level', 'chief_complaint', 'bp_systolic', 'bp_diastolic', 'pulse', 'temperature',
        'resp_rate', 'spo2', 'weight_kg', 'height_cm', 'blood_sugar', 'flags', 'notes', 'triaged_by',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'flags' => 'array',
            'temperature' => 'decimal:1',
            'weight_kg' => 'decimal:1',
            'height_cm' => 'decimal:1',
            'blood_sugar' => 'decimal:1',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triaged_by');
    }

    public function getBmiAttribute(): ?float
    {
        if (! $this->weight_kg || ! $this->height_cm) {
            return null;
        }
        $m = (float) $this->height_cm / 100;

        return $m > 0 ? round((float) $this->weight_kg / ($m * $m), 1) : null;
    }

    public function getLevelNameAttribute(): string
    {
        return Clinical::triageName($this->level) ?? '—';
    }

    public function getBpAttribute(): ?string
    {
        return $this->bp_systolic && $this->bp_diastolic ? "{$this->bp_systolic}/{$this->bp_diastolic}" : null;
    }

    /** Vitals outside usual adult ranges, for highlighting. */
    public function abnormal(): array
    {
        $out = [];
        if ($this->bp_systolic && ($this->bp_systolic >= 160 || $this->bp_systolic < 90)) $out['bp'] = true;
        if ($this->bp_diastolic && ($this->bp_diastolic >= 100 || $this->bp_diastolic < 60)) $out['bp'] = true;
        if ($this->pulse && ($this->pulse > 110 || $this->pulse < 50)) $out['pulse'] = true;
        if ($this->temperature && ((float) $this->temperature >= 38.0 || (float) $this->temperature < 35.5)) $out['temperature'] = true;
        if ($this->resp_rate && ($this->resp_rate > 24 || $this->resp_rate < 10)) $out['resp_rate'] = true;
        if ($this->spo2 && $this->spo2 < 94) $out['spo2'] = true;
        if ($this->blood_sugar && ((float) $this->blood_sugar < 4.0 || (float) $this->blood_sugar > 11.1)) $out['blood_sugar'] = true;

        return $out;
    }
}
