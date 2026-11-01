<?php

namespace App\Enums;

enum ShippingZone: string
{
    case InsideDhaka = 'inside_dhaka';
    case NearbyDhaka = 'nearby_dhaka';
    case OutsideDhaka = 'outside_dhaka';

    /**
     * The zone a delivery district falls in.
     */
    public static function forDistrict(string $district): self
    {
        return match (true) {
            in_array($district, config('shop.inside_dhaka_districts'), true) => self::InsideDhaka,
            in_array($district, config('shop.nearby_dhaka_districts'), true) => self::NearbyDhaka,
            default => self::OutsideDhaka,
        };
    }

    /**
     * Every district a customer can pick at checkout.
     *
     * @return list<string>
     */
    public static function districts(): array
    {
        return array_merge(...array_values(config('shop.divisions')));
    }

    /**
     * Human readable label.
     */
    public function label(): string
    {
        return config("shop.shipping.{$this->value}.label");
    }

    /**
     * Delivery charge in BDT before any free delivery threshold.
     */
    public function cost(): int
    {
        return config("shop.shipping.{$this->value}.cost");
    }
}
