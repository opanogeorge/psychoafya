<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Super administrator',
        'staff' => 'Clinic staff',
        'doctor' => 'Doctor / Clinician',
        'patient' => 'Patient',
        'pharmacy' => 'Partner pharmacy',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'pending' => 'Pending approval',
        'suspended' => 'Suspended',
    ];

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'avatar_path',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /* ---------- Roles ---------- */

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Super administrators have every permission and can't be restricted. */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    /** Can this user open the admin panel at all? */
    public function canAccessAdmin(): bool
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->isStaff() && (bool) $this->accessRole?->allows($permission);
    }

    /** The staff role (Receptionist, Clinic Manager…) that sets this user's permissions. */
    public function accessRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->isStaff()
            ? ($this->accessRole?->name ?? 'Staff (no role)')
            : (self::ROLES[$this->role] ?? ucfirst($this->role));
    }

    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }

    public function isPatient(): bool
    {
        return $this->role === 'patient';
    }

    public function isPharmacy(): bool
    {
        return $this->role === 'pharmacy';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'admin', 'staff' => $this->hasPermission('dashboard.view') ? 'admin.dashboard' : 'profile.edit',
            'doctor' => 'doctor.dashboard',
            'pharmacy' => 'pharmacy.dashboard',
            default => 'patient.dashboard',
        };
    }

    /* ---------- Relations ---------- */

    public function doctorProfile(): HasOne
    {
        return $this->hasOne(DoctorProfile::class);
    }

    public function patientProfile(): HasOne
    {
        return $this->hasOne(PatientProfile::class);
    }

    public function partnerPharmacy(): HasOne
    {
        return $this->hasOne(PartnerPharmacy::class);
    }

    /** Services a doctor offers. */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'doctor_service')->withPivot('fee', 'visit_format');
    }

    /** Appointments booked by this patient. */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'user_id');
    }

    /** Appointments assigned to this doctor. */
    public function doctorAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    /* ---------- Scopes ---------- */

    public function scopeRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }

    /** Doctors whose practising licence is current (or every doctor, if licences aren't tracked). */
    public function scopeLicensed(Builder $query): Builder
    {
        if (! config('psychoafia.licenses.enabled')) {
            return $query;
        }

        return $query->whereHas('doctorProfile', fn ($q) => $q->where(fn ($w) => $w
            ->where(fn ($v) => $v->where('license_status', 'verified')->whereDate('license_expires_on', '>=', today()))
            // renewal allowance given by an admin (ends automatically after the date)
            ->orWhereDate('license_grace_until', '>=', today())));
    }

    public function latestLicense(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DoctorLicense::class)->latestOfMany();
    }

    public function doctorLicenses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DoctorLicense::class)->latest('id');
    }

    /**
     * Approved doctors shown publicly on the website (team, home, about pages).
     * Shown even when their licence has lapsed – use ->licensed() as well wherever they could be booked or assigned.
     */
    public function scopePublicDoctors(Builder $query): Builder
    {
        return $query->where('role', 'doctor')
            ->where('status', 'active')
            ->whereHas('doctorProfile', fn ($q) => $q->where('is_public', true))
            ->with('doctorProfile')
            ->join('doctor_profiles', 'doctor_profiles.user_id', '=', 'users.id')
            ->orderBy('doctor_profiles.sort_order')
            ->orderBy('users.name')
            ->select('users.*');
    }

    /** Can be booked or given work: active, and licence current (when licences are tracked). */
    public function isBookable(): bool
    {
        return $this->isDoctor() && $this->isActive()
            && (! config('psychoafia.licenses.enabled') || ! \App\Services\LicenseTracker::blocks($this->loadMissing('doctorProfile')));
    }

    /* ---------- Display helpers ---------- */

    /** "Dr. Jane Achieng" for doctors, plain name otherwise. */
    public function getDisplayNameAttribute(): string
    {
        $title = $this->isDoctor() ? $this->doctorProfile?->title : null;

        return trim(($title ? $title.' ' : '').$this->name);
    }

    public function getInitialsAttribute(): string
    {
        return Str::of($this->name)->explode(' ')->filter()->take(2)
            ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }
}
