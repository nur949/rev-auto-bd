@extends('admin.layout')

@php
    use App\Support\Money;

    $districtSales = max(1, (int) $districts->sum('sales'));
@endphp

@section('title', 'Reports')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg">
            <h1 class="page-title">Sales report</h1>
            <div class="text-secondary mt-1">{{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}. Sales leave out cancelled orders.</div>
        </div>
        <div class="col-12 col-lg-auto">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-6 col-sm-auto">
                    <label class="form-label" for="from">From</label>
                    <input type="date" id="from" name="from" value="{{ old('from', $from->format('Y-m-d')) }}" class="form-control @error('from') is-invalid @enderror" max="{{ now()->format('Y-m-d') }}">
                    @error('from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-sm-auto">
                    <label class="form-label" for="to">To</label>
                    <input type="date" id="to" name="to" value="{{ old('to', $to->format('Y-m-d')) }}" class="form-control @error('to') is-invalid @enderror">
                    @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-sm-auto">
                    <button type="submit" class="btn btn-primary w-100">Show report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="row g-0">
        <div class="col-6 col-lg p-3 border-end border-bottom border-lg-bottom-0">
            <div class="stat-label">Orders</div>
            <div class="stat-value">{{ number_format($summary['orders']) }}</div>
        </div>
        <div class="col-6 col-lg p-3 border-lg-end border-bottom border-lg-bottom-0">
            <div class="stat-label">Sales</div>
            <div class="stat-value">{{ Money::bdt($summary['sales']) }}</div>
        </div>
        <div class="col-6 col-lg p-3 border-end border-bottom border-lg-bottom-0">
            <div class="stat-label">Average order</div>
            <div class="stat-value">{{ Money::bdt($summary['average']) }}</div>
        </div>
        <div class="col-6 col-lg p-3 border-lg-end border-bottom border-lg-bottom-0">
            <div class="stat-label">Delivered</div>
            <div class="stat-value">{{ number_format($summary['delivered']) }}</div>
        </div>
        <div class="col-12 col-lg p-3">
            <div class="stat-label">Cancelled</div>
            <div class="stat-value">{{ number_format($summary['cancelled']) }}</div>
            @if($summary['orders'] > 0)
                <div class="small text-secondary">{{ round($summary['cancelled'] / $summary['orders'] * 100) }}% of orders</div>
            @endif
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Day by day</h2></div>
            <div class="table-responsive" style="max-height:640px">
                <table class="table table-vcenter card-table table-sticky">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th class="num">Orders</th>
                            <th class="num">Sales</th>
                            <th class="num">Delivered</th>
                            <th class="num">Cancelled</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daily as $day)
                            <tr class="{{ $day['orders'] === 0 ? 'text-secondary' : '' }}">
                                <td class="text-nowrap">{{ $day['day']->format('d M Y, D') }}</td>
                                <td class="num">{{ number_format($day['orders']) }}</td>
                                <td class="num {{ $day['orders'] ? 'fw-semibold' : '' }}">{{ Money::bdt($day['sales']) }}</td>
                                <td class="num">{{ number_format($day['delivered']) }}</td>
                                <td class="num">{{ number_format($day['cancelled']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">Top 10 products</h2></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr><th>Product</th><th class="num">Qty</th><th class="num">Sales</th></tr>
                    </thead>
                    <tbody>
                        @forelse($topProducts as $item)
                            <tr>
                                <td class="text-break-all" style="min-width:160px">{{ $item->product_name }}</td>
                                <td class="num">{{ number_format($item->quantity) }}</td>
                                <td class="num">{{ Money::bdt($item->sales) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-secondary">No products sold in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Sales by district</h2></div>
            <div class="table-responsive" style="max-height:480px">
                <table class="table table-vcenter card-table table-sticky">
                    <thead>
                        <tr><th>District</th><th class="num">Orders</th><th class="num">Sales</th><th class="num">Share</th></tr>
                    </thead>
                    <tbody>
                        @forelse($districts as $district)
                            <tr>
                                <td class="text-break-all">{{ $district->city ?: 'Not given' }}</td>
                                <td class="num">{{ number_format($district->orders) }}</td>
                                <td class="num">{{ Money::bdt($district->sales) }}</td>
                                <td class="num text-secondary">{{ round($district->sales / $districtSales * 100) }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-secondary">No orders in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
