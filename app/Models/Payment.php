<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'appointment_id', 'user_id', 'method', 'amount', 'phone', 'status',
        'merchant_request_id', 'checkout_request_id', 'mpesa_receipt', 'result_code',
        'result_desc', 'raw_callback', 'recorded_by', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'raw_callback' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public const METHODS = ['mpesa' => 'M-Pesa', 'card' => 'Card / bank', 'cash' => 'Cash'];

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->method] ?? ucfirst((string) $this->method);
    }

    public function getAmountLabelAttribute(): string
    {
        return config('psychoafia.currency', 'KES').' '.number_format((float) $this->amount);
    }
}
