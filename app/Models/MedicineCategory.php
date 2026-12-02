<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MedicineCategory extends Model
{
    protected $fillable = ['name', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Category names for dropdowns and the search box. */
    public static function names(bool $activeOnly = true): array
    {
        return static::query()->when($activeOnly, fn ($q) => $q->active())->orderBy('name')->pluck('name')->all();
    }

    /** Find by name (any case) or create it – used when a new category is typed on a medicine. */
    public static function ensure(?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $existing = static::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
        if ($existing) {
            if (! $existing->is_active) {
                $existing->update(['is_active' => true]);
            }

            return $existing->name;
        }

        return static::create(['name' => $name])->name;
    }
}
