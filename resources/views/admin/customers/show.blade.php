@extends('admin.layout')

@php
    use App\Models\Customer;
    use App\Support\Money;
@endphp

@section('title', $customer->name)

@section('breadcrumb')
    <a href="{{ route('admin.customers.index') }}" class="text-reset">Customers</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate">{{ $customer->name }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title text-break-all">
                {{ $customer->name }}
                @if($customer->isBlocked())
                    <span class="badge bg-red-lt ms-2">Blocked</span>
                @else
                    <span class="badge bg-green-lt ms-2">Active</span>
                @endif
            </h1>
            <div class="text-secondary mt-1">Customer since {{ $customer->created_at->format('d M Y, h:i A') }}</div>
        </div>
        <div class="col-12 col-md-auto">
            <div class="btn-list">
                <a href="tel:{{ $customer->phone }}" class="btn btn-outline-secondary">
                    @include('admin.partials.icon', ['name' => 'phone', 'size' => 16])<span class="ms-1">Call</span>
                </a>
                <a href="https://wa.me/88{{ Customer::normalizePhone($customer->phone) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                    @include('admin.partials.icon', ['name' => 'whatsapp', 'size' => 16])<span class="ms-1">WhatsApp</span>
                </a>
                <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}" data-confirm="{{ $customer->isBlocked() ? 'Unblock '.$customer->name.'?' : 'Mark '.$customer->name.' as blocked?' }}">
                    @csrf
                    <button type="submit" class="btn {{ $customer->isBlocked() ? 'btn-outline-success' : 'btn-outline-danger' }}">{{ $customer->isBlocked() ? 'Unblock' : 'Block' }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="row g-0">
        <div class="col-6 col-lg-3 p-3 border-end border-bottom border-lg-bottom-0">
            <div class="stat-label">Orders</div>
            <div class="stat-value">{{ number_format($totals->orders) }}</div>
        </div>
        <div class="col-6 col-lg-3 p-3 border-lg-end border-bottom border-lg-bottom-0">
            <div class="stat-label">Spent, not counting cancelled</div>
            <div class="stat-value">{{ Money::bdt($totals->spent) }}</div>
        </div>
        <div class="col-6 col-lg-3 p-3 border-end">
            <div class="stat-label">Delivered</div>
            <div class="stat-value">{{ number_format($totals->delivered) }}</div>
        </div>
        <div class="col-6 col-lg-3 p-3">
            <div class="stat-label">Cancelled</div>
            <div class="stat-value">{{ number_format($totals->cancelled) }}</div>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Contact</h2></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-4 fw-normal text-secondary">Phone</dt>
                    <dd class="col-8"><a href="tel:{{ $customer->phone }}" class="text-reset">{{ $customer->phone }}</a></dd>
                    <dt class="col-4 fw-normal text-secondary">Email</dt>
                    <dd class="col-8 text-break-all">{{ $customer->email ?: '-' }}</dd>
                    <dt class="col-4 fw-normal text-secondary">District</dt>
                    <dd class="col-8">{{ $customer->district ?: '-' }}</dd>
                    <dt class="col-4 fw-normal text-secondary">Address</dt>
                    <dd class="col-8 mb-0 text-break-all">{{ $customer->address ?: '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Orders, latest first</h2></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Delivered to</th>
                            <th class="num">Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td class="text-nowrap">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                                    <div class="order-meta">{{ $order->created_at->format('d M Y, h:i A') }}</div>
                                </td>
                                <td style="min-width:200px">
                                    <div>{{ $order->customer_name }}</div>
                                    <div class="order-meta text-break-all">{{ Str::limit($order->address, 70) }}, <strong>{{ $order->city }}</strong></div>
                                </td>
                                <td class="num fw-semibold">{{ Money::bdt($order->total) }}</td>
                                <td><span class="badge bg-{{ $order->status->color() }}-lt">{{ $order->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state">
                                        @include('admin.partials.icon', ['name' => 'inbox', 'size' => 40])
                                        <div>No orders linked to this customer yet.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($orders->hasPages())
                <div class="card-footer d-flex justify-content-end">
                    {{ $orders->onEachSide(1)->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
