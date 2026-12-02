<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineBatch extends Model
{
    protected $fillable = ['medicine_id', 'batch_no', 'expiry_date', 'quantity', 'unit_cost', 'supplier', 'supplier_id'];

    protected function casts(): array
    {
        return ['expiry_date' => 'date', 'quantity' => 'integer', 'unit_cost' => 'decimal:2'];
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function supplierRecord(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date->lt(today());
    }

    public function expiresSoon(int $days = 90): bool
    {
        return $this->expiry_date && ! $this->isExpired() && $this->expiry_date->lte(today()->addDays($days));
    }

    public function getLabelAttribute(): string
    {
        return ($this->batch_no ?: 'No batch no.').($this->expiry_date ? ' · exp '.$this->expiry_date->format('M Y') : '');
    }
}
