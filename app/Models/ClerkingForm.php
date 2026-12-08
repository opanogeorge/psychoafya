<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClerkingForm extends Model
{
    protected $fillable = ['key', 'name', 'short_name', 'description', 'color', 'definition', 'is_system', 'is_active', 'sort_order', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['definition' => 'array', 'is_system' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function editor(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }

    /** Patient records or services that use this form (then it can only be hidden, not deleted). */
    public function usageCount(): int
    {
        return ClinicalRecord::where('form_type', $this->key)->count() + Service::where(fn ($q) => $q->where('clerking_form', $this->key)->orWhereJsonContains('clerking_forms', $this->key))->count();
    }
}
