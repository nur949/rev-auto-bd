@extends('admin.layout')

@php
    use App\Enums\OrderStatus;
    use App\Http\Controllers\Admin\ProductCustomerController;
    use App\Support\Money;

    $exportQuery = $product ? array_filter(['product_id' => $product->id, 'status' => $status?->value]) : [];
@endphp

@section('title', 'Buyers by product')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Buyers by product</h1>
            <div class="text-secondary mt-1">Everyone who ordered one product, one row per phone number.</div>
        </div>
        @if($buyers && $buyers->total() > 0)
            <div class="col-12 col-md-auto">
                <a href="{{ route('admin.product-customers.export', $exportQuery) }}" class="btn btn-outline-secondary w-100">
                    @include('admin.partials.icon', ['name' => 'download', 'size' => 16])<span class="ms-1">Download CSV</span>
                </a>
            </div>
        @endif
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label class="form-label" for="product_id">Product</label>
                <select id="product_id" name="product_id" class="form-select @error('product_id') is-invalid @enderror" required>
                    <option value="">Choose a product</option>
                    @foreach($products as $option)
                        <option value="{{ $option->id }}" @selected($product?->id === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
                @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label" for="status">Order status</label>
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                    <option value="">Any status</option>
                    @foreach(OrderStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
                    @endforeach
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <button type="submit" class="btn btn-primary w-100">Show buyers</button>
            </div>
        </form>
    </div>
</div>

@if(! $product)
    <div class="card">
        <div class="empty-state">
            @include('admin.partials.icon', ['name' => 'list', 'size' => 40])
            <div>Choose a product to see who bought it.</div>
        </div>
    </div>
@else
    <div class="card">
        <div class="card-header">
            <h2 class="card-title text-break-all">{{ $product->name }} <span class="text-secondary fw-normal ms-1">{{ number_format($buyers->total()) }} {{ Str::plural('buyer', $buyers->total()) }}</span></h2>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>Buyer</th>
                        <th>Address</th>
                        <th class="num">Qty</th>
                        <th class="num">Orders</th>
                        <th class="num">Spent</th>
                        <th>Last order</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($buyers as $buyer)
                        @php $lastStatus = OrderStatus::tryFrom((string) $buyer->last_status); @endphp
                        <tr>
                            <td style="min-width:180px">
                                <div class="fw-semibold text-break-all">{{ $buyer->customer_name }}</div>
                                <div class="order-meta d-flex flex-wrap align-items-center gap-2">
                                    <a href="tel:{{ $buyer->phone }}" class="text-reset">{{ $buyer->phone }}</a>
                                    <a href="{{ ProductCustomerController::whatsappUrl($buyer->phone) }}" target="_blank" rel="noopener" class="text-success" aria-label="WhatsApp {{ $buyer->customer_name }}">
                                        @include('admin.partials.icon', ['name' => 'whatsapp', 'size' => 16])
                                    </a>
                                    <button type="button" class="btn btn-sm btn-ghost-secondary p-1" data-copy="{{ $buyer->phone }}" aria-label="Copy phone number">Copy</button>
                                </div>
                            </td>
                            <td style="min-width:220px" class="order-meta text-break-all">{{ Str::limit($buyer->address, 90) }}, <strong>{{ $buyer->city }}</strong></td>
                            <td class="num">{{ number_format($buyer->quantity) }}</td>
                            <td class="num">{{ number_format($buyer->orders_count) }}</td>
                            <td class="num fw-semibold">{{ Money::bdt($buyer->spent) }}</td>
                            <td class="text-nowrap">
                                <div class="order-meta">{{ \Illuminate\Support\Carbon::parse($buyer->last_order_at)->format('d M Y, h:i A') }}</div>
                                @if($lastStatus)
                                    <span class="badge bg-{{ $lastStatus->color() }}-lt">{{ $lastStatus->label() }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    @include('admin.partials.icon', ['name' => 'inbox', 'size' => 40])
                                    <div>{{ $status ? 'No '.strtolower($status->label()).' orders for this product.' : 'Nobody has ordered this product yet.' }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($buyers->hasPages())
            <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="small text-secondary">{{ $buyers->firstItem() }} to {{ $buyers->lastItem() }} of {{ number_format($buyers->total()) }}</span>
                {{ $buyers->onEachSide(1)->links() }}
            </div>
        @endif
    </div>
@endif
@endsection
