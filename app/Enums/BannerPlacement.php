<?php

namespace App\Enums;

enum BannerPlacement: string
{
    case Hero = 'hero';
    case Category = 'category';

    /**
     * Human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Hero => 'Home slider',
            self::Category => 'Category promo',
        };
    }
}
