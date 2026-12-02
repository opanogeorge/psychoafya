<?php

namespace App\Models;

use App\Support\SettingsRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Site settings edited in Admin → Settings.
 * Each key is a dot path inside config('psychoafia'), e.g. "contact.phone".
 * Values are loaded over the config file on every request (see AppServiceProvider).
 * Secrets (SMTP password, SMS API key) are stored encrypted with your APP_KEY.
 */
class Setting extends Model
{
    public const CACHE_KEY = 'psychoafia.settings';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    /** @return array<string, mixed> decrypted values, keyed by dot path */
    public static function allCached(): array
    {
        $raw = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());

        foreach (SettingsRegistry::SECRETS as $secret) {
            if (filled($raw[$secret] ?? null)) {
                try {
                    $raw[$secret] = Crypt::decryptString($raw[$secret]);
                } catch (\Throwable) {
                    $raw[$secret] = null; // APP_KEY changed – re-enter the secret
                }
            }
        }

        return $raw;
    }

    public static function put(string $key, mixed $value): void
    {
        if (in_array($key, SettingsRegistry::SECRETS, true) && filled($value)) {
            $value = Crypt::encryptString($value);
        }

        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
