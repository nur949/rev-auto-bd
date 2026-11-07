<?php

namespace App\Enums;

use App\Models\Setting;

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
    /**
     * The admin sets one charge for Dhaka and one for everywhere else; config holds the fallback.
     */
    public function cost(): int
    {
        $key = $this === self::InsideDhaka ? 'delivery_inside' : 'delivery_outside';

        return (int) Setting::get($key, config("shop.shipping.{$this->value}.cost"));
    }

    /**
     * Orders at or above this subtotal ship free. Null when the admin turned free delivery off.
     */
    public static function freeShippingOver(): ?int
    {
        $value = Setting::get('free_shipping_min', config('shop.free_shipping_over'));

        return filled($value) && (int) $value > 0 ? (int) $value : null;
    }

    public static function costFor(self $zone, int $subtotal): int
    {
        $freeOver = self::freeShippingOver();

        return $freeOver !== null && $subtotal >= $freeOver ? 0 : $zone->cost();
    }
}
