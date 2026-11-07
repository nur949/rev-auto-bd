<?php

namespace App\Support;

use App\Enums\ShippingZone;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class StoreSettings
{
    public const PAGES_CACHE_KEY = 'store.footer_pages';

    /**
     * Everything the storefront needs from the admin settings. Secrets are never part of it.
     *
     * @return array<string, mixed>
     */
    public static function forStorefront(): array
    {
        $hotline = (string) Setting::get('hotline', '');
        $whatsapp = (string) Setting::get('whatsapp', $hotline);

        return [
            'name' => Setting::get('site_name', config('app.name')),
            'tagline' => Setting::get('site_tagline'),
            'logo' => '/'.ltrim((string) Setting::get('logo', 'images/logo/rev-auto-bd.png'), '/'),
            'hotline' => $hotline,
            'hotline_display' => self::displayPhone($hotline),
            'hotline_tel' => self::telPhone($hotline),
            'whatsapp' => self::waPhone($whatsapp),
            'whatsapp_display' => self::displayPhone($whatsapp),
            'email' => Setting::get('email'),
            'address' => Setting::get('address'),
            'office_hours' => Setting::get('office_hours', '10am to 10pm'),
            'social' => array_filter([
                'facebook' => Setting::get('facebook'),
                'facebook_secondary' => Setting::get('facebook_secondary'),
                'instagram' => Setting::get('instagram'),
                'youtube' => Setting::get('youtube'),
                'tiktok' => Setting::get('tiktok'),
            ]),
            'shipping' => [
                'inside_dhaka' => ['label' => ShippingZone::InsideDhaka->label(), 'cost' => ShippingZone::InsideDhaka->cost()],
                'outside_dhaka' => ['label' => ShippingZone::OutsideDhaka->label(), 'cost' => ShippingZone::OutsideDhaka->cost()],
            ],
            'inside_dhaka_districts' => config('shop.inside_dhaka_districts'),
            'free_shipping_over' => ShippingZone::freeShippingOver(),
            'fb_pixel_id' => Setting::get('fb_pixel_id'),
            'footer_pages' => Cache::rememberForever(self::PAGES_CACHE_KEY, fn () => Page::where('is_active', true)
                ->where('show_in_footer', true)
                ->orderBy('title')
                ->get(['title', 'slug'])
                ->toArray()),
        ];
    }

    /**
     * 01878740480 becomes 01878-740480, the way the number is printed on the shop.
     */
    public static function displayPhone(string $phone): string
    {
        $digits = self::localDigits($phone);

        return strlen($digits) === 11 ? substr($digits, 0, 5).'-'.substr($digits, 5) : $phone;
    }

    public static function telPhone(string $phone): string
    {
        $digits = self::localDigits($phone);

        return $digits === '' ? '' : '+88'.$digits;
    }

    public static function waPhone(string $phone): string
    {
        $digits = self::localDigits($phone);

        return $digits === '' ? '' : '88'.$digits;
    }

    private static function localDigits(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return str_starts_with($digits, '880') ? substr($digits, 2) : $digits;
    }
}
