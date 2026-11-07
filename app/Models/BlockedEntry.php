<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['type', 'value', 'reason'])]
class BlockedEntry extends Model
{
    public const TYPE_IP = 'ip';

    public const TYPE_DEVICE = 'device';

    private const CACHE_KEY = 'blocked_entries';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Every blocked value, grouped by type.
     *
     * @return array{ip: list<string>, device: list<string>}
     */
    public static function values(): array
    {
        $entries = static::query()->get(['type', 'value'])->groupBy('type');

        return [
            'ip' => $entries->get(self::TYPE_IP, collect())->pluck('value')->all(),
            'device' => $entries->get(self::TYPE_DEVICE, collect())->pluck('value')->all(),
        ];
    }

    public static function isBlocked(?string $ip, ?string $deviceId): bool
    {
        $blocked = Cache::remember(self::CACHE_KEY, 300, fn () => static::query()->get(['type', 'value'])
            ->groupBy('type')
            ->map(fn ($entries) => $entries->pluck('value')->flip()->all())
            ->all());

        return ($ip && isset($blocked[self::TYPE_IP][$ip]))
            || ($deviceId && isset($blocked[self::TYPE_DEVICE][$deviceId]));
    }
}
