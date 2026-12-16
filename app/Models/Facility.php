<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A mental health facility listed under "Our clinics". Suggested by anyone, shown only once verified. */
class Facility extends Model
{
    public const TYPES = [
        'our_clinic' => 'Our clinic / branch',
        'psychiatric_hospital' => 'Psychiatric hospital or unit',
        'hospital' => 'Hospital with mental health services',
        'clinic' => 'Mental health clinic',
        'health_centre' => 'Health centre / dispensary',
        'rehab' => 'Rehabilitation (addiction) centre',
        'mat' => 'MAT clinic',
        'counselling' => 'Counselling centre',
        'support_group' => 'Community / support group',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'pending' => ['Awaiting verification', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
        'approved' => ['Verified & listed', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'rejected' => ['Not listed', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
    ];

    protected $fillable = [
        'name', 'type', 'is_ours', 'county', 'town', 'address', 'latitude', 'longitude', 'phone', 'email', 'website',
        'services', 'opening_hours', 'submitted_name', 'submitted_phone', 'submitted_email', 'submitted_role', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_ours' => 'boolean', 'latitude' => 'float', 'longitude' => 'float', 'reviewed_at' => 'datetime'];
    }

    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function submitter(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by'); }

    public function scopeListed(Builder $q): Builder
    {
        return $q->where('status', 'approved');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function getLocationAttribute(): string
    {
        return trim($this->town.', '.$this->county.' County', ', ');
    }

    public function getMapUrlAttribute(): string
    {
        $q = $this->latitude && $this->longitude ? $this->latitude.','.$this->longitude : $this->name.', '.$this->town.', '.$this->county.', Kenya';

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($q);
    }

    /** Distance in km from a point (haversine). */
    public function distanceFrom(?float $lat, ?float $lng): ?float
    {
        if ($lat === null || $lng === null || ! $this->latitude || ! $this->longitude) {
            return null;
        }
        $r = 6371;
        $dLat = deg2rad($this->latitude - $lat);
        $dLng = deg2rad($this->longitude - $lng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad($this->latitude)) * sin($dLng / 2) ** 2;

        return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
    }
}
