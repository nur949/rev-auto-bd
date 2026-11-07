<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const SECTIONS = [
        'general' => 'Store and logo',
        'contact' => 'Contact',
        'social' => 'Social links',
        'shipping' => 'Delivery charge',
        'duplicate-order' => 'Repeat orders',
        'pixels' => 'Tracking pixels',
        'fraud-api' => 'Fraud check',
        'courier-api' => 'Couriers',
    ];

    /**
     * Validation rules per section. Only these keys can ever be written from the admin.
     *
     * @var array<string, array<string, list<string>>>
     */
    private const RULES = [
        'general' => [
            'site_name' => ['required', 'string', 'max:80'],
            'site_tagline' => ['nullable', 'string', 'max:160'],
        ],
        'contact' => [
            'hotline' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]+$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:300'],
            'office_hours' => ['nullable', 'string', 'max:120'],
        ],
        'social' => [
            'facebook' => ['nullable', 'url:https', 'max:255'],
            'facebook_secondary' => ['nullable', 'url:https', 'max:255'],
            'instagram' => ['nullable', 'url:https', 'max:255'],
            'youtube' => ['nullable', 'url:https', 'max:255'],
            'tiktok' => ['nullable', 'url:https', 'max:255'],
        ],
        'shipping' => [
            'delivery_inside' => ['required', 'integer', 'min:0', 'max:5000'],
            'delivery_outside' => ['required', 'integer', 'min:0', 'max:5000'],
            'free_shipping_min' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ],
        'duplicate-order' => [
            'duplicate_block_enabled' => ['boolean'],
            'duplicate_window_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'duplicate_block_message' => ['required', 'string', 'max:300'],
        ],
        'pixels' => [
            'fb_pixel_id' => ['nullable', 'digits_between:10,20'],
            'gtm_id' => ['nullable', 'string', 'max:20', 'regex:/^GTM-[A-Z0-9]+$/'],
            'ga_id' => ['nullable', 'string', 'max:20', 'regex:/^G-[A-Z0-9]+$/'],
            'fb_capi_enabled' => ['boolean'],
            'fb_capi_token' => ['nullable', 'string', 'max:500'],
            'fb_capi_test_code' => ['nullable', 'string', 'max:40', 'alpha_num'],
        ],
        'fraud-api' => [
            'bdcourier_api_key' => ['nullable', 'string', 'max:200'],
        ],
        'courier-api' => [
            'steadfast_api_key' => ['nullable', 'string', 'max:200'],
            'steadfast_secret_key' => ['nullable', 'string', 'max:200'],
            'pathao_base_url' => ['nullable', 'url:https', 'max:255'],
            'pathao_client_id' => ['nullable', 'string', 'max:100'],
            'pathao_client_secret' => ['nullable', 'string', 'max:200'],
            'pathao_username' => ['nullable', 'string', 'max:120'],
            'pathao_password' => ['nullable', 'string', 'max:200'],
            'pathao_store_id' => ['nullable', 'integer'],
            'pathao_city_id' => ['nullable', 'integer'],
            'pathao_zone_id' => ['nullable', 'integer'],
            'pathao_item_weight' => ['nullable', 'numeric', 'min:0.1', 'max:50'],
            'carrybee_base_url' => ['nullable', 'url:https', 'max:255'],
            'carrybee_api_key' => ['nullable', 'string', 'max:200'],
            'carrybee_secret_key' => ['nullable', 'string', 'max:200'],
            'carrybee_city' => ['nullable', 'string', 'max:60'],
            'carrybee_item_weight' => ['nullable', 'numeric', 'min:0.1', 'max:50'],
        ],
    ];

    private const BOOLEANS = ['duplicate_block_enabled', 'fb_capi_enabled'];

    /**
     * @var array<string, string>
     */
    private const IMAGES = [
        'logo' => 'mimes:png,jpg,jpeg,webp|max:1024',
        'logo_light' => 'mimes:png,jpg,jpeg,webp|max:1024',
        'favicon' => 'mimes:png,ico,webp|max:256',
    ];

    public function edit(string $section = 'general'): View
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        $values = collect(Setting::get())->except(Setting::SECRET_KEYS)->all();
        $secrets = collect(Setting::SECRET_KEYS)->mapWithKeys(fn (string $key) => [$key => Setting::hasSecret($key)])->all();

        return view('admin.settings.edit', [
            'section' => $section,
            'sections' => self::SECTIONS,
            'values' => $values,
            'secrets' => $secrets,
        ]);
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        $rules = self::RULES[$section];

        if ($section === 'general') {
            foreach (self::IMAGES as $key => $rule) {
                $rules[$key] = ['nullable', 'file', ...explode('|', $rule)];
            }
        }

        $validated = $request->validate($rules);
        $values = [];

        foreach (array_keys(self::RULES[$section]) as $key) {
            if (in_array($key, self::BOOLEANS, true)) {
                $values[$key] = $request->boolean($key) ? '1' : '0';

                continue;
            }

            // Secrets are write only: an empty box keeps the saved value, the clear box removes it.
            if (in_array($key, Setting::SECRET_KEYS, true)) {
                if ($request->boolean('clear_'.$key)) {
                    $values[$key] = '';
                } elseif (filled($validated[$key] ?? null)) {
                    $values[$key] = trim($validated[$key]);
                }

                continue;
            }

            $values[$key] = isset($validated[$key]) ? trim((string) $validated[$key]) : '';
        }

        if ($section === 'general') {
            foreach (array_keys(self::IMAGES) as $key) {
                if ($request->hasFile($key)) {
                    $this->deleteUpload(Setting::get($key));
                    $values[$key] = 'storage/'.$request->file($key)->storeAs('branding', $key.'-'.Str::lower(Str::random(10)).'.'.$request->file($key)->extension(), 'public');
                }
            }
        }

        Setting::put($values);

        return redirect()->route('admin.settings', $section)->with('success', self::SECTIONS[$section].' saved.');
    }

    /**
     * Only files uploaded here are removed; the logos shipped in public/images stay.
     */
    private function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/branding/')) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}
