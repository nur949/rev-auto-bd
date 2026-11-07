@php
    $store = \App\Support\StoreSettings::forStorefront();
    $setting = fn (string $key) => \App\Models\Setting::get($key);
    // Formats are enforced when the admin saves them; the checks here keep a bad row from breaking the page.
    $pixelId = preg_match('/^\d{10,20}$/', (string) $store['fb_pixel_id']) ? $store['fb_pixel_id'] : null;
    $gtmId = preg_match('/^GTM-[A-Z0-9]+$/', (string) $setting('gtm_id')) ? $setting('gtm_id') : null;
    $gaId = preg_match('/^G-[A-Z0-9]+$/', (string) $setting('ga_id')) ? $setting('ga_id') : null;
    $store['fb_pixel_id'] = $pixelId;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $store['name'] }} - Car Accessories Online Shop in Bangladesh</title>
    <meta name="description" content="{{ $store['tagline'] ?: 'Car interior, exterior, care, electronics, lighting and more, delivered across Bangladesh.' }}">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <meta name="theme-color" content="#ffffff">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=open-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <script>window.__SHOP__ = @js($store);</script>
    @if($gtmId)
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($gtmId));</script>
    @endif
    @if($gaId)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@js($gaId));</script>
    @endif
    @if($pixelId)
        <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@js($pixelId));fbq('track','PageView');</script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @if($gtmId)
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>
    @endif
    <div id="app"></div>
</body>
</html>
