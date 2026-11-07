@extends('admin.layout')

@section('title', 'Dashboard')

@php
    use App\Enums\OrderStatus;
    use App\Support\Money;

    $monthChange = $stats['last_month_sales'] > 0
        ? (int) round(($stats['month_sales'] - $stats['last_month_sales']) / $stats['last_month_sales'] * 100)
        : null;
@endphp

@section('content')
<div class="page-header mb-4">
    <div class="row g-2 align-items-end">
        <div class="col">
            <div class="page-pretitle">{{ now()->format('l, d F Y') }}</div>
            <h1 class="page-title">{{ $greeting }}, {{ strtok(auth()->user()->name, ' ') }}</h1>
        </div>
        @if($stats['pending_orders'] && auth()->user()->canSection('orders'))
            <div class="col-12 col-sm-auto">
                <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-primary w-100">
                    Confirm {{ $stats['pending_orders'] }} pending {{ Str::plural('order', $stats['pending_orders']) }}
                </a>
            </div>
        @endif
    </div>
</div>

<div class="card mb-3">
    <div class="row g-0">
        <div class="col-6 col-lg-3 p-3 border-end border-bottom border-lg-bottom-0">
            <div class="stat-label">Sales today</div>
            <div class="stat-value">{{ Money::bdt($stats['today_sales']) }}</div>
            <div class="small text-secondary">{{ $stats['today_orders'] }} {{ Str::plural('order', $stats['today_orders']) }}</div>
        </div>
        <div class="col-6 col-lg-3 p-3 border-lg-end border-bottom border-lg-bottom-0">
            <div class="stat-label">This month</div>
            <div class="stat-value">{{ Money::bdt($stats['month_sales']) }}</div>
            <div class="small {{ $monthChange === null ? 'text-secondary' : ($monthChange >= 0 ? 'text-success' : 'text-danger') }}">
                @if($monthChange === null)
                    No sales last month
                @else
                    {{ $monthChange >= 0 ? '+' : '' }}{{ $monthChange }}% against last month
                @endif
            </div>
        </div>
        <div class="col-6 col-lg-3 p-3 border-end">
            <div class="stat-label">Orders, all time</div>
            <div class="stat-value">{{ number_format($stats['orders']) }}</div>
            <div class="small text-secondary">{{ Money::bdt($stats['lifetime_sales']) }} in sales</div>
        </div>
        <div class="col-6 col-lg-3 p-3">
            <div class="stat-label">Customers</div>
            <div class="stat-value">{{ number_format($stats['customers']) }}</div>
            <div class="small text-secondary">{{ number_format($stats['products']) }} products listed</div>
        </div>
    </div>
</div>

<div class="row row-cards mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">
                <h2 class="card-title">Sales, last 14 days</h2>
                <div class="card-actions small text-secondary">Cancelled orders are left out</div>
            </div>
            <div class="card-body">
                @if($trend->sum('orders') === 0)
                    <div class="empty-state">
                        @include('admin.partials.icon', ['name' => 'chart', 'size' => 40])
                        <div>No orders in the last 14 days yet.</div>
                    </div>
                @else
                    <div class="d-flex align-items-end gap-1" style="height:180px" role="img" aria-label="Daily sales for the last 14 days">
                        @foreach($trend as $point)
                            <div class="flex-fill d-flex flex-column justify-content-end h-100" title="{{ $point['day']->format('d M') }}: {{ Money::bdt($point['sales']) }}, {{ $point['orders'] }} orders">
                                <div style="height:{{ max(2, round($point['sales'] / $trendMax * 100)) }}%;background:{{ $point['day']->isToday() ? 'var(--ra-accent)' : 'var(--tblr-border-color)' }};border-radius:2px 2px 0 0"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between small text-secondary mt-2">
                        <span>{{ $trend->first()['day']->format('d M') }}</span>
                        <span>Best day {{ Money::bdt($trendMax) }}</span>
                        <span>Today</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title">Orders by status</h2></div>
            <div class="list-group list-group-flush">
                @foreach(OrderStatus::cases() as $status)
                    <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2">
                        <span><span class="badge bg-{{ $status->color() }} me-2 p-1"></span>{{ $status->label() }}</span>
                        <span class="fw-semibold font-monospace">{{ $statusBreakdown[$status->value] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Latest orders</h2>
                <div class="card-actions"><a href="{{ route('admin.orders.index') }}">All orders</a></div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr><th>Order</th><th>Customer</th><th>Status</th><th class="num">Total</th></tr>
                    </thead>
                    <tbody>
                        @forelse($latestOrders as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                                    <div class="small text-secondary">{{ $order->created_at->format('d M, h:i A') }}</div>
                                </td>
                                <td>
                                    {{ $order->customer_name }}
                                    <div class="small text-secondary">{{ $order->phone }}</div>
                                </td>
                                <td><span class="badge bg-{{ $order->status->color() }}-lt">{{ $order->status->label() }}</span></td>
                                <td class="num">{{ Money::bdt($order->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty-state">No orders yet. New checkouts appear here.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">Best sellers, 30 days</h2></div>
            <div class="list-group list-group-flush">
                @forelse($topProducts as $row)
                    <div class="list-group-item py-2">
                        <div class="text-truncate" title="{{ $row->product_name }}">{{ $row->product_name }}</div>
                        <div class="small text-secondary">{{ (int) $row->sold }} sold, {{ Money::bdt($row->revenue) }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Nothing sold in the last 30 days.</div>
                @endforelse
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Low stock</h2>
                <div class="card-actions small text-secondary">{{ $stats['low_stock'] }} at 5 or less</div>
            </div>
            <div class="list-group list-group-flush">
                @forelse($lowStock as $product)
                    <a href="{{ auth()->user()->canSection('products') ? route('admin.products.edit', $product) : '#' }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-2">
                        @if($product->image)<img src="{{ asset($product->image) }}" alt="" class="table-img" loading="lazy">@endif
                        <span class="flex-fill text-truncate">{{ $product->name }}</span>
                        <span class="badge text-nowrap flex-shrink-0 {{ $product->stock === 0 ? 'bg-red-lt' : 'bg-yellow-lt' }}">{{ $product->stock }} left</span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">Every product has more than 5 in stock.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
