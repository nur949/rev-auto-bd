<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class StoreSettingsSeeder extends Seeder
{
    /**
     * Rev Auto BD's current details. Only missing keys are written, so admin edits survive a re-run.
     */
    public function run(): void
    {
        $defaults = [
            'site_name' => 'Rev Auto BD',
            'site_tagline' => 'Car accessories, care products and parts',
            'logo' => 'images/logo/rev-auto-bd.png',
            'logo_light' => 'images/logo/rev-auto-bd-white.png',
            'favicon' => 'favicon.ico',
            'hotline' => '01878740480',
            'whatsapp' => '01878740480',
            'email' => 'revautobd@gmail.com',
            'address' => '220/2/A, Begum Rokeya Sarani, Metro Pillar 334, Agargaon, Taltola, Dhaka',
            'facebook' => 'https://www.facebook.com/share/1Deau3QhPw/',
            'facebook_secondary' => 'https://www.facebook.com/share/1F59oEyfMv/',
            'delivery_inside' => '60',
            'delivery_outside' => '130',
            'free_shipping_min' => '5000',
            'duplicate_block_enabled' => '0',
            'duplicate_window_minutes' => '30',
            'duplicate_block_message' => 'You placed an order a few minutes ago. Call {hotline} if you need to change it.',
        ];

        $existing = Setting::query()->pluck('key')->all();

        Setting::put(array_diff_key($defaults, array_flip($existing)));
    }
}
