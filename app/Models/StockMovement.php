<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    /** type => [label, direction (+1 in / −1 out / 0 either), pill classes] */
    public const TYPES = [
        'opening' => ['Opening stock', 1, 'bg-sky-50 text-sky-700 ring-sky-600/20'],
        'receipt' => ['Stock received', 1, 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'dispense' => ['Dispensed', -1, 'bg-violet-50 text-violet-700 ring-violet-600/20'],
        'return' => ['Returned to stock', 1, 'bg-teal-50 text-teal-700 ring-teal-600/20'],
        'adjust_in' => ['Adjustment (+)', 1, 'bg-slate-100 text-slate-700 ring-slate-500/20'],
        'adjust_out' => ['Adjustment (−)', -1, 'bg-slate-100 text-slate-700 ring-slate-500/20'],
        'expired' => ['Expired – removed', -1, 'bg-rose-50 text-rose-700 ring-rose-600/20'],
        'damaged' => ['Damaged / lost', -1, 'bg-rose-50 text-rose-700 ring-rose-600/20'],
        'reversal' => ['Dispense reversed', 1, 'bg-amber-50 text-amber-800 ring-amber-600/20'],
    ];

    /** Adjustment reasons offered on the Adjust form: type => label. */
    public const ADJUSTMENTS = [
        'adjust_in' => 'Stock count correction – add',
        'adjust_out' => 'Stock count correction – remove',
        'return' => 'Returned by patient / ward',
        'expired' => 'Expired – remove from stock',
        'damaged' => 'Damaged, lost or stolen',
    ];

    protected $fillable = ['medicine_id', 'batch_id', 'type', 'quantity', 'balance_after', 'reason', 'reference', 'appointment_id', 'clinical_record_id', 'user_id'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'balance_after' => 'integer', 'created_at' => 'datetime'];
    }

    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
    public function batch(): BelongsTo { return $this->belongsTo(MedicineBatch::class, 'batch_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }

    public function getTypeLabelAttribute(): string { return self::TYPES[$this->type][0] ?? $this->type; }
    public function getTypeClassesAttribute(): string { return self::TYPES[$this->type][2] ?? ''; }
}
