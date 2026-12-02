<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = ['name', 'contact_person', 'phone', 'email', 'address', 'kra_pin', 'payment_terms', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public static function names(): array
    {
        return static::active()->orderBy('name')->pluck('name')->all();
    }

    /** Find by name (any case) or create – used when a new supplier is typed while receiving stock. */
    public static function ensure(?string $name): ?self
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $s = static::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first() ?? static::create(['name' => $name]);
        if (! $s->is_active) {
            $s->update(['is_active' => true]);
        }

        return $s;
    }
}
