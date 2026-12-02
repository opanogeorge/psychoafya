<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentTransfer extends Model
{
    protected $fillable = ['appointment_id', 'from_doctor_id', 'to_doctor_id', 'transferred_by', 'reason'];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function fromDoctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_doctor_id');
    }

    public function toDoctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_doctor_id');
    }

    public function by(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }
}
