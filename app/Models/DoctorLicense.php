<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorLicense extends Model
{
    public const STATUSES = [
        'unverified' => ['Awaiting verification', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
        'verified' => ['Verified', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'rejected' => ['Rejected', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
    ];

    protected $fillable = ['user_id', 'license_number', 'file_path', 'original_name', 'issued_on', 'expires_on', 'status', 'submitted_by', 'reviewed_by', 'reviewed_at', 'review_note', 'ai_reading'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'expires_on' => 'date', 'reviewed_at' => 'datetime', 'ai_reading' => 'array'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function submitter(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by'); }

    public function isImage(): bool
    {
        return in_array(strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    }
}
