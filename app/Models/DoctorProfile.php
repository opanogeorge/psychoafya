<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorProfile extends Model
{
    public const TITLES = ['Dr.', 'Prof.', 'Mr.', 'Ms.', 'Mrs.'];

    protected $fillable = [
        'title', 'specialty', 'qualifications', 'registration_number', 'years_experience',
        'bio', 'languages', 'practice_county', 'practice_town', 'practice_address', 'available_days', 'available_from', 'available_to', 'offers_telehealth', 'zoom_user', 'is_public', 'sort_order',
        'current_license_id', 'license_issued_on', 'license_expires_on', 'license_status', 'license_reminded_days',
        'license_grace_until', 'license_grace_reason', 'license_grace_by', 'license_grace_at',
    ];

    protected function casts(): array
    {
        return ['available_days' => 'array', 
            'offers_telehealth' => 'boolean',
            'is_public' => 'boolean',
            'years_experience' => 'integer',
            'sort_order' => 'integer',
            'license_issued_on' => 'date',
            'license_expires_on' => 'date',
            'license_reminded_days' => 'integer',
            'license_grace_until' => 'date',
            'license_grace_at' => 'datetime',
        ];
    }

    public function graceGrantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'license_grace_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currentLicense(): BelongsTo
    {
        return $this->belongsTo(DoctorLicense::class, 'current_license_id');
    }
}
