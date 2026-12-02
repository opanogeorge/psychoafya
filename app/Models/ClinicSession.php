<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

class ClinicSession extends Model
{
    public const WEEKDAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    public const MODES = [
        'all' => 'In person & video',
        'in_person' => 'In person only',
        'telepsychiatry' => 'Video only',
    ];

    protected $fillable = ['key', 'name', 'start_time', 'end_time', 'capacity', 'days', 'mode', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'capacity' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Services offered in this session. None attached = every service. */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'clinic_session_service');
    }

    /** Clinicians working in this session. None attached = any clinician. */
    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'clinic_session_doctor');
    }

    public function hasDoctor(?int $doctorId): bool
    {
        if (! $doctorId) {
            return true;
        }

        $ids = $this->relationLoaded('doctors') ? $this->doctors->pluck('id') : $this->doctors()->pluck('users.id');

        return $ids->isEmpty() || $ids->contains($doctorId);
    }

    public function offersService(?int $serviceId): bool
    {
        if (! $serviceId) {
            return true;
        }

        $ids = $this->relationLoaded('services') ? $this->services->pluck('id') : $this->services()->pluck('services.id');

        return $ids->isEmpty() || $ids->contains($serviceId);
    }

    public function getServicesLabelAttribute(): string
    {
        $names = $this->services->pluck('name');

        return $names->isEmpty() ? 'All services' : $names->implode(', ');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('start_time');
    }

    public function runsOn(int $isoWeekday): bool
    {
        return in_array($isoWeekday, array_map('intval', $this->days ?? []), true);
    }

    public function allowsMode(?string $mode): bool
    {
        return $this->mode === 'all' || $mode === null || $this->mode === $mode;
    }

    /** "8:00am – 12:00pm" */
    public function getHoursAttribute(): string
    {
        return Carbon::parse($this->start_time)->format('g:ia').' – '.Carbon::parse($this->end_time)->format('g:ia');
    }

    /** "Morning (8:00am – 12:00pm)" */
    public function getLabelAttribute(): string
    {
        return "{$this->name} ({$this->hours})";
    }

    public function getDaysLabelAttribute(): string
    {
        $days = collect($this->days ?? [])->map(fn ($d) => (int) $d)->sort()->values();

        if ($days->all() === [1, 2, 3, 4, 5]) {
            return 'Mon – Fri';
        }
        if ($days->all() === [1, 2, 3, 4, 5, 6]) {
            return 'Mon – Sat';
        }
        if ($days->count() === 7) {
            return 'Every day';
        }

        return $days->map(fn ($d) => self::WEEKDAYS[$d] ?? $d)->implode(', ');
    }
}
