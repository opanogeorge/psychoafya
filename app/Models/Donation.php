<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Donation extends Model
{
    public const METHODS = ['mpesa' => 'M-Pesa', 'card' => 'Card / bank (online)', 'cash' => 'Cash', 'bank' => 'Bank transfer', 'other' => 'Other'];

    public const STATUSES = ['pending' => 'Waiting for PIN', 'paid' => 'Received', 'failed' => 'Not completed', 'cancelled' => 'Cancelled'];

    protected $fillable = [
        'reference', 'amount', 'frequency', 'method', 'phone', 'name', 'email', 'message', 'anonymous', 'status',
        'merchant_request_id', 'checkout_request_id', 'mpesa_receipt', 'result_code', 'result_desc', 'raw_callback',
        'user_id', 'recorded_by', 'note', 'paid_at', 'next_reminder_on',
    ];

    protected $hidden = ['raw_callback'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'anonymous' => 'boolean',
            'raw_callback' => 'array',
            'paid_at' => 'datetime',
            'next_reminder_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Donation $d) {
            if (blank($d->reference)) {
                do {
                    $ref = 'D'.strtoupper(Str::random(9));
                } while (static::where('reference', $ref)->exists());
                $d->reference = $ref;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopePaid($q)
    {
        return $q->where('status', 'paid');
    }

    /** Name shown to staff: anonymous givers stay anonymous even in the admin list. */
    public function getDonorLabelAttribute(): string
    {
        return $this->anonymous ? 'Anonymous' : ($this->name ?: 'Well-wisher');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusClassesAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            'pending' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            default => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
