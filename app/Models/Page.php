<?php

namespace App\Models;

use App\Support\StoreSettings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['title', 'slug', 'content', 'show_in_footer', 'is_active'])]
class Page extends Model
{
    protected static function booted(): void
    {
        $forget = fn () => Cache::forget(StoreSettings::PAGES_CACHE_KEY);
        static::saved($forget);
        static::deleted($forget);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_in_footer' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
