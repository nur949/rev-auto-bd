@extends('admin.layout')

@section('title', $sections[$section])

@php
    $value = fn (string $key, $default = '') => old($key, $values[$key] ?? $default);

    $fields = match ($section) {
        'general' => [
            ['site_name', 'Store name', 'text', 'Shown in the browser tab, invoices and emails.'],
            ['site_tagline', 'Tagline', 'text', 'One short line under the store name in search results.'],
        ],
        'contact' => [
            ['hotline', 'Call number', 'tel', 'The number customers call. Shown in the header, footer and invoices.'],
            ['whatsapp', 'WhatsApp number', 'tel', 'Used for the WhatsApp button on product pages.'],
            ['email', 'Email', 'email', null],
            ['address', 'Shop address', 'textarea', null],
            ['office_hours', 'Opening hours', 'text', 'For example: Saturday to Thursday, 10am to 8pm'],
        ],
        'social' => [
            ['facebook', 'Facebook page', 'url', null],
            ['facebook_secondary', 'Second Facebook page', 'url', null],
            ['instagram', 'Instagram', 'url', null],
            ['youtube', 'YouTube', 'url', null],
            ['tiktok', 'TikTok', 'url', null],
        ],
        'shipping' => [
            ['delivery_inside', 'Inside Dhaka (taka)', 'number', null],
            ['delivery_outside', 'Outside Dhaka (taka)', 'number', null],
            ['free_shipping_min', 'Free delivery from (taka)', 'number', 'Leave empty to always charge delivery.'],
        ],
        'duplicate-order' => [
            ['duplicate_block_enabled', 'Stop repeat orders from the same phone', 'switch', 'Useful against people who press the order button several times.'],
            ['duplicate_window_minutes', 'Within this many minutes', 'number', null],
            ['duplicate_block_message', 'Message the customer sees', 'textarea', 'Write {hotline} to insert the call number.'],
        ],
        'pixels' => [
            ['fb_pixel_id', 'Facebook Pixel ID', 'text', 'Numbers only, from Meta Events Manager.'],
            ['fb_capi_enabled', 'Send purchases through the Conversions API too', 'switch', 'Server side events still count when the browser blocks the pixel.'],
            ['fb_capi_token', 'Conversions API access token', 'secret', null],
            ['fb_capi_test_code', 'Test event code', 'text', 'Only while testing in Events Manager. Clear it afterwards.'],
            ['gtm_id', 'Google Tag Manager ID', 'text', 'Looks like GTM-XXXXXXX'],
            ['ga_id', 'Google Analytics ID', 'text', 'Looks like G-XXXXXXXXXX'],
        ],
        'fraud-api' => [
            ['bdcourier_api_key', 'BD Courier API key', 'secret', 'Used by the fraud check on orders to see a phone number\'s delivery history across couriers.'],
        ],
        'courier-api' => [
            ['heading', 'Steadfast'],
            ['steadfast_api_key', 'API key', 'secret', null],
            ['steadfast_secret_key', 'Secret key', 'secret', null],
            ['heading', 'Pathao'],
            ['pathao_base_url', 'API address', 'url', 'Usually https://api-hermes.pathao.com'],
            ['pathao_client_id', 'Client ID', 'text', null],
            ['pathao_client_secret', 'Client secret', 'secret', null],
            ['pathao_username', 'Login email', 'text', null],
            ['pathao_password', 'Login password', 'secret', null],
            ['pathao_store_id', 'Store ID', 'number', null],
            ['pathao_city_id', 'Default city ID', 'number', null],
            ['pathao_zone_id', 'Default zone ID', 'number', null],
            ['pathao_item_weight', 'Parcel weight (kg)', 'number', null],
            ['heading', 'Carrybee'],
            ['carrybee_base_url', 'API address', 'url', null],
            ['carrybee_api_key', 'API key', 'secret', null],
            ['carrybee_secret_key', 'Secret key', 'secret', null],
            ['carrybee_city', 'Default city', 'text', null],
            ['carrybee_item_weight', 'Parcel weight (kg)', 'number', null],
        ],
    };
@endphp

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title">Settings</h1>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-3">
        <nav class="list-group list-group-transparent d-none d-lg-flex" aria-label="Settings sections">
            @foreach($sections as $key => $label)
                <a href="{{ route('admin.settings', $key) }}" class="list-group-item list-group-item-action {{ $section === $key ? 'active fw-semibold' : '' }}" @if($section === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="d-lg-none">
            <label class="visually-hidden" for="settings-section">Section</label>
            <select id="settings-section" class="form-select" data-navigate>
                @foreach($sections as $key => $label)
                    <option value="{{ route('admin.settings', $key) }}" @selected($section === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-12 col-lg-9">
        <form method="POST" action="{{ route('admin.settings.update', $section) }}" enctype="multipart/form-data" class="card" autocomplete="off">
            @csrf
            <div class="card-header"><h2 class="card-title">{{ $sections[$section] }}</h2></div>
            <div class="card-body">
                @if(in_array($section, ['courier-api', 'fraud-api', 'pixels'], true))
                    <div class="alert alert-info">Keys are stored encrypted and never shown again. Leave a key box empty to keep the saved one.</div>
                @endif

                @if($section === 'general')
                    <div class="row g-3 mb-4">
                        @foreach(['logo' => ['Logo', 'For the shop header and invoices. PNG with a transparent background, about 600 x 160.', 'images/logo/rev-auto-bd.png'], 'logo_light' => ['Logo on dark', 'White version for the admin sidebar and dark sections.', 'images/logo/rev-auto-bd-white.png'], 'favicon' => ['Browser icon', 'Square PNG or ICO, at least 64 x 64.', 'favicon.ico']] as $key => [$label, $hint, $fallback])
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="{{ $key }}">{{ $label }}</label>
                                <div class="p-2 mb-2 border rounded {{ $key === 'logo_light' ? 'bg-dark' : 'bg-white' }}" style="height:72px;display:flex;align-items:center;justify-content:center">
                                    <img id="preview-{{ $key }}" src="{{ asset($values[$key] ?? $fallback) }}" alt="" style="max-height:56px;max-width:100%;width:auto">
                                </div>
                                <input type="file" id="{{ $key }}" name="{{ $key }}" accept=".png,.jpg,.jpeg,.webp{{ $key === 'favicon' ? ',.ico' : '' }}" class="form-control @error($key) is-invalid @enderror" data-preview="#preview-{{ $key }}">
                                @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-hint">{{ $hint }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($section === 'shipping')
                    <div class="alert alert-warning">Inside Dhaka is the Dhaka district only. Every other district pays the outside Dhaka rate.</div>
                @endif

                <div class="row g-3">
                    @foreach($fields as $field)
                        @if($field[0] === 'heading')
                            <div class="col-12 {{ $loop->first ? '' : 'pt-3 mt-2 border-top' }}"><h3 class="h4 mb-0">{{ $field[1] }}</h3></div>
                            @continue
                        @endif

                        @php [$key, $label, $type, $hint] = $field; @endphp

                        <div class="{{ in_array($type, ['textarea', 'switch'], true) ? 'col-12' : 'col-12 col-md-6' }}">
                            @if($type === 'switch')
                                <input type="hidden" name="{{ $key }}" value="0">
                                <label class="form-check form-switch mb-0">
                                    <input type="checkbox" class="form-check-input" name="{{ $key }}" value="1" @checked($value($key) === '1')>
                                    <span class="form-check-label">{{ $label }}</span>
                                </label>
                            @elseif($type === 'secret')
                                <label class="form-label" for="{{ $key }}">
                                    {{ $label }}
                                    @if($secrets[$key] ?? false)
                                        <span class="badge bg-green-lt ms-1">Saved</span>
                                    @else
                                        <span class="badge bg-secondary-lt ms-1">Not set</span>
                                    @endif
                                </label>
                                <input type="password" id="{{ $key }}" name="{{ $key }}" class="form-control @error($key) is-invalid @enderror" autocomplete="new-password" placeholder="{{ ($secrets[$key] ?? false) ? 'Leave empty to keep the saved key' : 'Paste the key' }}">
                                @if($secrets[$key] ?? false)
                                    <label class="form-check mt-1 mb-0">
                                        <input type="checkbox" class="form-check-input" name="clear_{{ $key }}" value="1">
                                        <span class="form-check-label small">Remove the saved key</span>
                                    </label>
                                @endif
                            @elseif($type === 'textarea')
                                <label class="form-label" for="{{ $key }}">{{ $label }}</label>
                                <textarea id="{{ $key }}" name="{{ $key }}" rows="3" class="form-control @error($key) is-invalid @enderror">{{ $value($key) }}</textarea>
                            @else
                                <label class="form-label" for="{{ $key }}">{{ $label }}</label>
                                <input type="{{ $type }}" id="{{ $key }}" name="{{ $key }}" value="{{ $value($key) }}" class="form-control @error($key) is-invalid @enderror" @if($type === 'number') inputmode="decimal" step="any" min="0" @endif>
                            @endif
                            @error($key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            @if($hint)<div class="form-hint">{{ $hint }}</div>@endif
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">Save {{ Str::lower($sections[$section]) }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
