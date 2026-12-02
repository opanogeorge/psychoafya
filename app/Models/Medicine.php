<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    public const FORMS = ['tablet' => 'Tablet', 'capsule' => 'Capsule', 'syrup' => 'Syrup / suspension', 'injection' => 'Injection', 'depot' => 'Depot injection', 'patch' => 'Patch', 'cream' => 'Cream / ointment', 'drops' => 'Drops', 'inhaler' => 'Inhaler', 'other' => 'Other'];

    public const UNITS = ['tablet' => 'tablets', 'capsule' => 'capsules', 'ml' => 'ml', 'bottle' => 'bottles', 'vial' => 'vials', 'ampoule' => 'ampoules', 'patch' => 'patches', 'tube' => 'tubes', 'pack' => 'packs', 'piece' => 'pieces'];

    public const CATEGORIES = ['Antidepressant', 'Antipsychotic', 'Depot antipsychotic', 'Mood stabiliser', 'Anxiolytic / hypnotic', 'Anticholinergic', 'Stimulant / ADHD', 'Dementia', 'Substance use', 'Vitamin / supplement', 'Other'];

    protected $fillable = ['name', 'generic_name', 'strength', 'form', 'unit', 'category', 'code', 'reorder_level', 'unit_cost', 'unit_price', 'is_active', 'notes'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'reorder_level' => 'integer',
            'stock_on_hand' => 'integer',
            'unit_cost' => 'decimal:2',
            'unit_price' => 'decimal:2',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeLow(Builder $q): Builder
    {
        return $q->where('stock_on_hand', '>', 0)->whereColumn('stock_on_hand', '<=', 'reorder_level');
    }

    public function getDisplayNameAttribute(): string
    {
        return trim($this->name.' '.$this->strength);
    }

    public function getUnitLabelAttribute(): string
    {
        return self::UNITS[$this->unit] ?? $this->unit;
    }

    /** out | low | ok */
    public function getStockStatusAttribute(): string
    {
        if ($this->stock_on_hand <= 0) return 'out';
        if ($this->stock_on_hand <= $this->reorder_level) return 'low';

        return 'ok';
    }

    public static function statusPill(string $status): array
    {
        return match ($status) {
            'out' => ['Out of stock', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
            'low' => ['Low stock', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
            default => ['In stock', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        };
    }

    /** For the prescribing type-ahead. */
    public function toSearchArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->display_name,
            'drug' => $this->name,
            'strength' => $this->strength,
            'form' => self::FORMS[$this->form] ?? $this->form,
            'unit' => $this->unit_label,
            'stock' => (int) $this->stock_on_hand,
            'status' => $this->stock_status,
            'cat' => $this->category,
            'g' => $this->generic_name,
        ];
    }
}
