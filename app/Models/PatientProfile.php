<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientProfile extends Model
{
    public const GENDERS = ['Female', 'Male', 'Other', 'Prefer not to say'];

    protected $fillable = [
        'date_of_birth', 'gender', 'address', 'county', 'town', 'emergency_contact_name',
        'emergency_contact_phone', 'emergency_contact_relationship', 'insurance_provider',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth?->age;
    }
}
