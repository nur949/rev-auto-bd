@extends('admin.layout')

@php
    use App\Models\Customer;
    use App\Models\Setting;
    use App\Support\Money;
    use Illuminate\Support\Carbon;

    $siteName = Setting::get('site_name', config('app.name'));
    $keep = array_filter(['q' => $search]);
@endphp

@section('title', 'Incomplete orders')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Incomplete orders</h1>
            <div class="text-secondary mt-1" style="max-width:70ch">People who filled in part of the checkout but did not place the order. Call or message them, then turn the cart into an order.</div>
        </div>
        <div class="col-12 col-md-auto">
            <form method="GET" class="d-flex gap-2" role="search">
                @if($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
                <label class="visually-hidden" for="incomplete-search">Search</label>
                <input type="search" id="incomplete-search" name="q" value="{{ $search }}" class="form-control" placeholder="Name, phone, address or IP">
                <button type="submit" class="btn btn-primary">Search</button>
            </form>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="row g-0">
        <div class="col-6 col-lg-3 p-3 border-end border-bottom border-lg-bottom-0">
            <div class="stat-label">Abandoned checkouts</div>
            <div class="stat-value">{{ number_format((int) $stats->total) }}</div>
        </div>
        <div class="col-6 col-lg-3 p-3 border-lg-end border-bottom border-lg-bottom-0">
            <div class="stat-label">With a phone number</div>
            <div class="stat-value">{{ number_format((int) $stats->reachable) }}</div>
        </div>
        <div class="col-6 col-lg-3 p-3 border-end">
            <div class="stat-label">Value left in carts</div>
            <div class="stat-value">{{ Money::bdt($stats->value) }}</div>
        </div>
        <div class="col-6 col-lg-3 p-3">
            <div class="stat-label">Last activity</div>
            <div class="stat-value fs-3">{{ $stats->latest ? Carbon::parse($stats->latest)->diffForHumans() : 'None yet' }}</div>
        </div>
    </div>
</div>

<nav class="status-tabs" aria-label="Filter">
    @foreach(['all' => 'All', 'phone' => 'Has phone', 'nophone' => 'No phone'] as $key => $label)
        <a href="{{ route('admin.incomplete.index', ($key === 'all' ? [] : ['filter' => $key]) + $keep) }}" class="{{ $filter === $key ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</nav>

<div class="bulk-bar mb-3">
    <div class="card card-body py-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <strong class="me-2"><span data-selected-count>0</span> selected</strong>
            <form method="POST" action="{{ route('admin.incomplete.bulk-convert') }}" class="d-flex gap-2" data-bulk data-confirm="Create orders from {count} carts? Carts without a valid phone or stock are skipped.">
                @csrf
                @if($agents->isNotEmpty())
                    <label class="visually-hidden" for="convert-agent">Give to</label>
                    <select id="convert-agent" name="agent" class="form-select form-select-sm">
                        <option value="">No agent</option>
                        <option value="random">Share between agents</option>
                        @foreach($agents as $agentOption)
                            <option value="{{ $agentOption->id }}">{{ $agentOption->name }}</option>
                        @endforeach
                    </select>
                @endif
                <button type="submit" class="btn btn-sm btn-primary">Create orders</button>
            </form>
            <form method="POST" action="{{ route('admin.incomplete.bulk-destroy') }}" data-bulk data-confirm="Remove {count} abandoned checkouts? This cannot be undone.">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th class="w-1"><input type="checkbox" class="form-check-input m-0" data-check-all aria-label="Select all on this page"></th>
                    <th>Customer</th>
                    <th>Cart</th>
                    <th class="num">Value</th>
                    <th>Last seen</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php
                        $phone = $row->phone ? Customer::normalizePhone($row->phone) : null;
                        $message = 'Assalamu alaikum'.($row->name ? ' '.$row->name : '').', you left some items in your cart at '.$siteName.'. Can we confirm the order for you?';
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="form-check-input m-0 row-check" value="{{ $row->id }}" aria-label="Select"></td>
                        <td style="min-width:220px">
                            <div class="fw-semibold">{{ $row->name ?: 'Name not given' }}</div>
                            @if($phone)
                                <div class="order-meta d-flex flex-wrap gap-2">
                                    <a href="tel:{{ $phone }}" class="text-reset">{{ $phone }}</a>
                                    <a href="https://wa.me/88{{ $phone }}?text={{ rawurlencode($message) }}" target="_blank" rel="noopener" class="text-success">WhatsApp</a>
                                </div>
                            @else
                                <div class="order-meta">No phone yet</div>
                            @endif
                            @if($row->address || $row->district)
                                <div class="order-meta text-break-all">{{ Str::limit(trim($row->address.', '.$row->district, ', '), 70) }}</div>
                            @endif
                            @if($row->ip)<div class="order-meta">IP {{ $row->ip }}</div>@endif
                        </td>
                        <td style="min-width:200px">
                            @forelse(collect($row->cart)->take(4) as $line)
                                <div class="small text-truncate" style="max-width:260px">{{ (int) ($line['quantity'] ?? 1) }} x {{ $line['name'] ?? 'Product #'.($line['product_id'] ?? '') }}</div>
                            @empty
                                <span class="small text-secondary">Empty cart</span>
                            @endforelse
                            @if(count($row->cart ?? []) > 4)
                                <div class="small text-secondary">and {{ count($row->cart) - 4 }} more</div>
                            @endif
                        </td>
                        <td class="num">{{ Money::bdt($row->cart_total) }}</td>
                        <td class="small text-secondary text-nowrap">{{ $row->updated_at->format('d M, h:i A') }}<div>{{ $row->updated_at->diffForHumans() }}</div></td>
                        <td>
                            <div class="d-flex gap-1">
                                <form method="POST" action="{{ route('admin.incomplete.convert', $row) }}" data-confirm="Create an order from this cart?">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap" @disabled(! $phone || empty($row->cart))>Make order</button>
                                </form>
                                <form method="POST" action="{{ route('admin.incomplete.destroy', $row) }}" data-confirm="Remove this abandoned checkout?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Remove">@include('admin.partials.icon', ['name' => 'trash', 'size' => 16])</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state">@include('admin.partials.icon', ['name' => 'refresh', 'size' => 40])<div>No abandoned checkouts. They show up here as soon as someone types a phone number at checkout and leaves.</div></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())
        <div class="card-footer">{{ $rows->links() }}</div>
    @endif
</div>
@endsection
