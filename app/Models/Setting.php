<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    private const CACHE_KEY = 'settings.all';

    /**
     * Gateway and API credentials are stored encrypted and never echoed back into admin forms.
     *
     * @var list<string>
     */
    public const SECRET_KEYS = [
        'fb_capi_token', 'bdcourier_api_key', 'steadfast_api_key', 'steadfast_secret_key',
        'pathao_client_secret', 'pathao_password', 'carrybee_api_key', 'carrybee_secret_key',
    ];

    /**
     * Read one setting, or every setting as a key => value array.
     */
    public static function get(?string $key = null, mixed $default = null): mixed
    {
        $all = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());

        if ($key === null) {
            return $all;
        }

        $value = $all[$key] ?? null;

        if ($value === null || $value === '') {
            return $default;
        }

        if (in_array($key, self::SECRET_KEYS, true)) {
            try {
                return Crypt::decryptString($value);
            } catch (Throwable) {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Save several settings at once and refresh the cache.
     *
     * @param  array<string, mixed>  $values
     */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::SECRET_KEYS, true) && filled($value)) {
                $value = Crypt::encryptString((string) $value);
            }

            static::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value) : $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Whether a secret has been saved, without revealing it.
     */
    public static function hasSecret(string $key): bool
    {
        return filled(static::get()[$key] ?? null);
    }
}
