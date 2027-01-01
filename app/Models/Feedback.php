<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Feedback extends Model
{
    protected $table = 'feedback';

    public const TYPES = ['suggestion' => 'Suggestion', 'complaint' => 'Complaint', 'compliment' => 'Compliment'];

    public const ABOUT = [
        'booking' => 'Booking an appointment',
        'clinician' => 'A clinician or session',
        'payment' => 'Payments or fees',
        'video' => 'Video consultation',
        'clinic' => 'A clinic or our staff',
        'website' => 'This website',
        'other' => 'Something else',
    ];

    public const STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'resolved' => 'Resolved'];

    protected $fillable = [
        'reference', 'type', 'about', 'message', 'name', 'email', 'phone', 'anonymous', 'wants_reply',
        'status', 'response', 'internal_note', 'responded_at', 'resolved_at', 'handled_by', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'anonymous' => 'boolean',
            'wants_reply' => 'boolean',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Feedback $f) {
            if (blank($f->reference)) {
                do {
                    $ref = 'FB-'.strtoupper(Str::random(6));
                } while (static::where('reference', $ref)->exists());
                $f->reference = $ref;
            }
        });
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function getFromLabelAttribute(): string
    {
        return $this->anonymous ? 'Anonymous' : ($this->name ?: 'Not given');
    }

    public function getTypeClassesAttribute(): string
    {
        return match ($this->type) {
            'complaint' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            'compliment' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            default => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        };
    }

    public function getStatusClassesAttribute(): string
    {
        return match ($this->status) {
            'resolved' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
            'in_progress' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            default => 'bg-brand-50 text-brand-800 ring-brand-600/20',
        };
    }
}
