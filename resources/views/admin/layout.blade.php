@php
    use App\Enums\OrderStatus;
    use App\Models\Order;
    use App\Models\Setting;

    $adminUser = auth()->user();
    $siteName = Setting::get('site_name', config('app.name'));
    $navCounts = $adminUser->canSection('orders')
        ? Order::visibleTo($adminUser)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')
        : collect();
    $navPending = $navCounts[OrderStatus::Pending->value] ?? 0;

    $navGroups = [
        'Sales' => [
            ['dashboard', 'admin.dashboard', 'admin.dashboard', 'Dashboard', 'home'],
            ['orders', 'admin.orders.index', 'admin.orders.*', 'Orders', 'cart', $navPending],
            ['incomplete', 'admin.incomplete.index', 'admin.incomplete.*', 'Incomplete orders', 'refresh'],
            ['callcenter', 'admin.call-center.index', 'admin.call-center.*', 'Call center', 'headset'],
            ['customers', 'admin.customers.index', 'admin.customers.*', 'Customers', 'users'],
            ['customers', 'admin.product-customers.index', 'admin.product-customers.*', 'Buyers by product', 'list'],
            ['reports', 'admin.reports', 'admin.reports', 'Reports', 'chart'],
        ],
        'Catalog' => [
            ['products', 'admin.products.index', 'admin.products.*', 'Products', 'box'],
            ['categories', 'admin.categories.index', 'admin.categories.*', 'Categories', 'grid'],
            ['brands', 'admin.brands.index', 'admin.brands.*', 'Brands', 'tag'],
            ['reviews', 'admin.reviews.index', 'admin.reviews.*', 'Reviews', 'star'],
        ],
        'Marketing' => [
            ['banners', 'admin.banners.index', 'admin.banners.*', 'Banners', 'photo'],
            ['coupons', 'admin.coupons.index', 'admin.coupons.*', 'Coupons', 'ticket'],
            ['landing', 'admin.landing.index', 'admin.landing.*', 'Landing pages', 'layout'],
        ],
        'Setup' => [
            ['settings', 'admin.settings', 'admin.settings*', 'Settings', 'settings'],
            ['settings', 'admin.pages.index', 'admin.pages.*', 'Pages', 'file'],
            ['settings', 'admin.blocks.index', 'admin.blocks.*', 'IP and device block', 'ban'],
            ['users', 'admin.users.index', 'admin.users.*', 'Staff', 'user'],
            ['users', 'admin.roles.index', 'admin.roles.*', 'Roles', 'shield'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'Dashboard') - {{ $siteName }} admin</title>
<link rel="icon" href="{{ asset(Setting::get('favicon', 'favicon.ico')) }}">
<script>
    (() => {
        let choice = 'system';
        try { choice = localStorage.getItem('admin-theme') || 'system'; } catch (e) {}
        const dark = choice === 'dark' || (choice === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Hind+Siliguri:wght@400;600&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
<link rel="stylesheet" href="{{ asset('panel-assets/admin.css') }}?v={{ filemtime(public_path('panel-assets/admin.css')) }}">
@stack('head')
</head>
<body class="layout-fluid">
<a href="#main" class="visually-hidden-focusable position-absolute top-0 start-0 p-2 bg-white">Skip to content</a>
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Open menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <a href="{{ route('admin.dashboard') }}" class="navbar-brand navbar-brand-autodark py-3">
                <img src="{{ asset(Setting::get('logo_light', 'images/logo/rev-auto-bd-white.png')) }}" alt="{{ $siteName }}">
            </a>
            <div class="collapse navbar-collapse" id="sidebar-menu">
                <ul class="navbar-nav pt-lg-1 pb-3">
                    @foreach($navGroups as $groupLabel => $links)
                        @php $visible = array_filter($links, fn ($link) => $adminUser->canSection($link[0])); @endphp
                        @continue(! $visible)
                        <li class="nav-group-label" role="presentation">{{ $groupLabel }}</li>
                        @foreach($visible as $link)
                            <li class="nav-item {{ request()->routeIs($link[2]) ? 'active' : '' }}">
                                <a class="nav-link" href="{{ route($link[1]) }}" @if(request()->routeIs($link[2])) aria-current="page" @endif>
                                    <span class="nav-link-icon">@include('admin.partials.icon', ['name' => $link[4]])</span>
                                    <span class="nav-link-title">{{ $link[3] }}</span>
                                    @if(! empty($link[5]))
                                        <span class="badge bg-red text-red-fg ms-auto">{{ $link[5] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </div>
        </div>
    </aside>

    <div class="page-wrapper">
        <header class="navbar navbar-expand-md d-print-none sticky-top">
            <div class="container-xl">
                <div class="d-flex align-items-center gap-2 text-secondary small">
                    @hasSection('breadcrumb')
                        @yield('breadcrumb')
                    @endif
                </div>
                <div class="navbar-nav flex-row order-md-last align-items-center gap-2 ms-auto">
                    <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex">
                        @include('admin.partials.icon', ['name' => 'external', 'size' => 16])
                        <span class="ms-1">View shop</span>
                    </a>
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-ghost-secondary" data-bs-toggle="dropdown" aria-label="Theme">
                            @include('admin.partials.icon', ['name' => 'theme', 'size' => 18])
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <button type="button" class="dropdown-item" data-theme-set="light">Light</button>
                            <button type="button" class="dropdown-item" data-theme-set="dark">Dark</button>
                            <button type="button" class="dropdown-item" data-theme-set="system">Follow system</button>
                        </div>
                    </div>
                    <div class="dropdown">
                        <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Account menu">
                            <span class="avatar avatar-sm avatar-initial">{{ mb_strtoupper(mb_substr($adminUser->name, 0, 1)) }}</span>
                            <span class="d-none d-xl-block ps-2">
                                <span class="d-block">{{ $adminUser->name }}</span>
                                <span class="d-block mt-1 small text-secondary">{{ $adminUser->is_admin ? 'Owner' : ($adminUser->role?->name ?? 'Staff') }}</span>
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <span class="dropdown-header text-break-all">{{ $adminUser->email }}</span>
                            <form action="{{ route('admin.logout') }}" method="POST">
                                @csrf
                                <button class="dropdown-item" type="submit">Sign out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="page-body" id="main">
            <div class="container-xl">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible" role="status">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if($errors->any() && ! View::hasSection('inline-errors'))
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1">Please fix the following:</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>

        <footer class="footer footer-transparent d-print-none">
            <div class="container-xl text-secondary small d-flex flex-wrap justify-content-between gap-2">
                <span>{{ $siteName }} admin, {{ now()->format('d M Y, h:i A') }}</span>
                <span>Developed by Fara IT Fusion Ltd.</span>
            </div>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/js/tabler.min.js"></script>
<script src="{{ asset('panel-assets/admin.js') }}?v={{ filemtime(public_path('panel-assets/admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
