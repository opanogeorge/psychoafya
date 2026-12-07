<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerPharmacy extends Model
{
    public const STATUSES = [
        'pending' => ['Awaiting approval', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
        'approved' => ['Approved', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'rejected' => ['Not approved', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
        'suspended' => ['Suspended', 'bg-slate-100 text-slate-700 ring-slate-500/20'],
    ];

    protected $fillable = [
        'name', 'licence_no', 'licence_expires_on', 'licence_path', 'pharmacist_name', 'pharmacist_reg_no',
        'phone', 'email', 'county', 'town', 'address', 'opening_hours', 'delivers',
    ];

    protected function casts(): array
    {
        return ['licence_expires_on' => 'date', 'delivers' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function prescriptions(): HasMany { return $this->hasMany(Prescription::class); }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', 'approved');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function licenceExpired(): bool
    {
        return (bool) $this->licence_expires_on?->endOfDay()->isPast();
    }

    /** Can receive prescriptions right now? */
    public function canReceive(): bool
    {
        return $this->isApproved() && ! $this->licenceExpired();
    }

    public function getLocationAttribute(): string
    {
        return trim($this->town.', '.$this->county.' County', ', ');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function getStatusClassesAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? '';
    }
}
