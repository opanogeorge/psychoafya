<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One access to a patient's record. Entries can't be changed or deleted from the application. */
class RecordAccessLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'view' => ['Viewed', 'bg-slate-100 text-slate-700 ring-slate-500/20'],
        'update' => ['Changed', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
        'create' => ['Added', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'delete' => ['Deleted', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
        'sign' => ['Signed', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'print' => ['Printed', 'bg-sky-50 text-sky-700 ring-sky-600/20'],
        'send' => ['Sent', 'bg-indigo-50 text-indigo-700 ring-indigo-600/20'],
        'export' => ['Exported', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'is_patient_record' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit entries cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit entries cannot be deleted.'));
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function patient(): BelongsTo { return $this->belongsTo(User::class, 'patient_id'); }

    public function getActionLabelAttribute(): string
    {
        return self::ACTIONS[$this->action][0] ?? ucfirst($this->action);
    }

    public function getActionClassesAttribute(): string
    {
        return self::ACTIONS[$this->action][1] ?? self::ACTIONS['view'][1];
    }
}
