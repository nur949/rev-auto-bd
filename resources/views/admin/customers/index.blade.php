@extends('admin.layout')

@php
    use App\Models\Customer;
    use App\Support\Money;

    $keep = array_filter(['q' => $search]);
    $tabs = [null => 'All', Customer::STATUS_ACTIVE => 'Active', Customer::STATUS_BLOCKED => 'Blocked'];
@endphp

@section('title', 'Customers')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Customers <span class="text-secondary fw-normal ms-1">{{ number_format($customers->total()) }}</span></h1>
        </div>
        <div class="col-12 col-md-auto">
            <form method="GET" class="d-flex gap-2" role="search">
                @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <label class="visually-hidden" for="customer-search">Search customers</label>
                <input type="search" id="customer-search" name="q" value="{{ $search }}" class="form-control" placeholder="Name or phone" maxlength="100">
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
        </div>
    </div>
</div>

<nav class="status-tabs" aria-label="Customer status">
    @foreach($tabs as $value => $label)
        <a href="{{ route('admin.customers.index', array_filter(['status' => $value ?: null]) + $keep) }}" class="{{ $status === ($value ?: null) ? 'active' : '' }}">
            {{ $label }}<span class="count">{{ $value ? ($counts[$value] ?? 0) : $counts->sum() }}</span>
        </a>
    @endforeach
</nav>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>District</th>
                    <th class="num">Orders</th>
                    <th class="num">Order value</th>
                    <th>Status</th>
                    <th>Since</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td style="min-width:200px">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="fw-semibold text-break-all">{{ $customer->name }}</a>
                            <div class="order-meta d-flex flex-wrap align-items-center gap-2">
                                <a href="tel:{{ $customer->phone }}" class="text-reset">{{ $customer->phone }}</a>
                                <a href="https://wa.me/88{{ Customer::normalizePhone($customer->phone) }}" target="_blank" rel="noopener" class="text-success" aria-label="WhatsApp {{ $customer->name }}">
                                    @include('admin.partials.icon', ['name' => 'whatsapp', 'size' => 16])
                                </a>
                            </div>
                        </td>
                        <td>{{ $customer->district ?: '-' }}</td>
                        <td class="num">{{ number_format($customer->orders_count) }}</td>
                        <td class="num">{{ Money::bdt($customer->orders_sum_total) }}</td>
                        <td>
                            @if($customer->isBlocked())
                                <span class="badge bg-red-lt">Blocked</span>
                            @else
                                <span class="badge bg-green-lt">Active</span>
                            @endif
                        </td>
                        <td class="text-nowrap text-secondary">{{ $customer->created_at->format('d M Y') }}</td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                                <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}" data-confirm="{{ $customer->isBlocked() ? 'Unblock '.$customer->name.'?' : 'Mark '.$customer->name.' as blocked?' }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $customer->isBlocked() ? 'btn-outline-success' : 'btn-outline-danger' }}">{{ $customer->isBlocked() ? 'Unblock' : 'Block' }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                @include('admin.partials.icon', ['name' => 'users', 'size' => 40])
                                <div>{{ $search !== '' ? 'No customer matches "'.$search.'".' : 'Customers appear here after their first order.' }}</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())
        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="small text-secondary">{{ $customers->firstItem() }} to {{ $customers->lastItem() }} of {{ number_format($customers->total()) }}</span>
            {{ $customers->onEachSide(1)->links() }}
        </div>
    @endif
</div>
@endsection
