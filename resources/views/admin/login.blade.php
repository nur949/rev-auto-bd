@php
    use App\Models\Setting;
    $siteName = Setting::get('site_name', config('app.name'));
@endphp
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sign in - {{ $siteName }} admin</title>
<link rel="icon" href="{{ asset(Setting::get('favicon', 'favicon.ico')) }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
<link rel="stylesheet" href="{{ asset('panel-assets/admin.css') }}?v={{ filemtime(public_path('panel-assets/admin.css')) }}">
</head>
<body>
<div class="login-shell">
    <aside class="login-aside">
        <img src="{{ asset(Setting::get('logo_light', 'images/logo/rev-auto-bd-white.png')) }}" alt="{{ $siteName }}">
        <div>
            <div class="rule"></div>
            <h1>Orders, stock and customers for {{ $siteName }}.</h1>
            <p>Confirm new orders, hand them to couriers and keep the catalog up to date. Staff see only the sections their role allows.</p>
        </div>
        <small>Developed by Fara IT Fusion Ltd.</small>
    </aside>

    <main class="login-main">
        <div class="login-box">
            <img src="{{ asset(Setting::get('logo', 'images/logo/rev-auto-bd.png')) }}" alt="{{ $siteName }}" class="logo-mobile">
            <h2 class="h2 mb-1">Sign in</h2>
            <p class="text-secondary mb-4">Use the email your account was created with.</p>

            <form method="POST" action="{{ route('admin.login.attempt') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required autofocus>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group input-group-flat">
                        <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
                        <span class="input-group-text">
                            <button type="button" class="btn btn-link btn-sm p-0 text-secondary" data-password-toggle="#password" aria-pressed="false">Show</button>
                        </span>
                    </div>
                </div>
                <label class="form-check mb-4">
                    <input type="checkbox" class="form-check-input" name="remember" value="1">
                    <span class="form-check-label">Keep me signed in on this device</span>
                </label>
                <button type="submit" class="btn btn-primary w-100 py-2">Sign in</button>
            </form>
        </div>
    </main>
</div>
<script src="{{ asset('panel-assets/admin.js') }}?v={{ filemtime(public_path('panel-assets/admin.js')) }}"></script>
</body>
</html>
