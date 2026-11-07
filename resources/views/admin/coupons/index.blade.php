@extends('admin.layout')

@php
    use App\Models\Coupon;
    use App\Support\Money;
@endphp

@section('title', 'Coupons')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Coupons <span class="text-secondary fw-normal ms-1">{{ number_format($coupons->total()) }}</span></h1>
        </div>
        <div class="col-12 col-md-auto">
            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="d-flex gap-2 flex-grow-1" role="search">
                    <label class="visually-hidden" for="coupon-search">Search coupons</label>
                    <input type="search" id="coupon-search" name="q" value="{{ $search }}" class="form-control" placeholder="Code" maxlength="40">
                    <button class="btn btn-outline-secondary" type="submit">Search</button>
                </form>
                <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary">
                    @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add coupon</span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th class="num">Discount</th>
                    <th class="num">Minimum order</th>
                    <th>Expires</th>
                    <th class="num">Used</th>
                    <th>Status</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($coupons as $coupon)
                    @php $expired = $coupon->expires_at && $coupon->expires_at->endOfDay()->isPast(); @endphp
                    <tr>
                        <td class="text-nowrap">
                            <a href="{{ route('admin.coupons.edit', $coupon) }}" class="fw-semibold font-monospace">{{ $coupon->code }}</a>
                            <button type="button" class="btn btn-sm btn-ghost-secondary p-1 ms-1" data-copy="{{ $coupon->code }}" aria-label="Copy code {{ $coupon->code }}">Copy</button>
                        </td>
                        <td class="num">{{ $coupon->type === Coupon::TYPE_PERCENT ? $coupon->value.'%' : Money::bdt($coupon->value) }}</td>
                        <td class="num">{{ $coupon->min_order > 0 ? Money::bdt($coupon->min_order) : '-' }}</td>
                        <td class="text-nowrap">{{ $coupon->expires_at?->format('d M Y') ?? 'No end date' }}</td>
                        <td class="num">{{ number_format($uses[$coupon->code] ?? 0) }}</td>
                        <td>
                            @if(! $coupon->is_active)
                                <span class="badge bg-secondary-lt">Off</span>
                            @elseif($expired)
                                <span class="badge bg-orange-lt">Expired</span>
                            @else
                                <span class="badge bg-green-lt">Active</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $coupon->code }}">
                                    @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                </a>
                                <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" data-confirm="Delete coupon {{ $coupon->code }}? Customers can no longer use it. This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $coupon->code }}">
                                        @include('admin.partials.icon', ['name' => 'trash', 'size' => 16])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                @include('admin.partials.icon', ['name' => 'ticket', 'size' => 40])
                                <div>{{ $search !== '' ? 'No coupon matches "'.$search.'".' : 'No coupons yet. Add one to give buyers a discount code at checkout.' }}</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($coupons->hasPages())
        <div class="card-footer d-flex justify-content-end">
            {{ $coupons->onEachSide(1)->links() }}
        </div>
    @endif
</div>
@endsection
