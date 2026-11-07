@extends('admin.layout')

@php
    $keep = array_filter(['q' => $search]);
    $tabs = [
        null => ['All', $counts['pending'] + $counts['approved']],
        'pending' => ['Waiting for approval', $counts['pending']],
        'approved' => ['Approved', $counts['approved']],
    ];
@endphp

@section('title', 'Reviews')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Reviews <span class="text-secondary fw-normal ms-1">{{ number_format($reviews->total()) }}</span></h1>
            <div class="text-secondary mt-1">Only approved reviews show on product pages and count toward the rating.</div>
        </div>
        <div class="col-12 col-md-auto">
            <form method="GET" class="d-flex gap-2" role="search">
                @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <label class="visually-hidden" for="review-search">Search reviews</label>
                <input type="search" id="review-search" name="q" value="{{ $search }}" class="form-control" placeholder="Product, customer or text">
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
        </div>
    </div>
</div>

<nav class="status-tabs" aria-label="Review status">
    @foreach($tabs as $key => [$label, $count])
        <a href="{{ route('admin.reviews.index', array_filter(['status' => $key ?: null]) + $keep) }}" class="{{ ($status ?? '') === $key ? 'active' : '' }}" @if(($status ?? '') === $key) aria-current="page" @endif>
            {{ $label }}<span class="count">{{ number_format($count) }}</span>
        </a>
    @endforeach
</nav>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Review</th>
                    <th>Status</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews as $review)
                    <tr>
                        <td style="min-width:200px">
                            <div class="d-flex align-items-center gap-2">
                                @if($review->product?->image)
                                    <img src="{{ asset($review->product->image) }}" alt="" class="table-img" loading="lazy">
                                @endif
                                @if($review->product)
                                    <a href="{{ route('admin.products.edit', $review->product) }}" class="text-reset small fw-semibold text-break-all">{{ $review->product->name }}</a>
                                @else
                                    <span class="text-secondary small">Product removed</span>
                                @endif
                            </div>
                        </td>
                        <td style="min-width:280px">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="review-stars" aria-label="{{ $review->rating }} out of 5 stars">
                                    @for($star = 1; $star <= 5; $star++)
                                        <span class="{{ $star <= $review->rating ? 'is-on' : '' }}">@include('admin.partials.icon', ['name' => 'star', 'size' => 14])</span>
                                    @endfor
                                </span>
                                <strong class="small">{{ $review->user?->name ?? 'Deleted account' }}</strong>
                                <span class="order-meta">{{ $review->created_at->format('d M Y, h:i A') }}</span>
                            </div>
                            <div class="text-break-all">{{ $review->body }}</div>
                        </td>
                        <td>
                            @if($review->is_approved)
                                <span class="badge bg-green-lt">Approved</span>
                            @else
                                <span class="badge bg-yellow-lt">Waiting</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                                    @csrf
                                    @if($review->is_approved)
                                        <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">
                                            @include('admin.partials.icon', ['name' => 'x', 'size' => 16])<span class="ms-1">Hide</span>
                                        </button>
                                    @else
                                        <button type="submit" class="btn btn-sm btn-outline-success text-nowrap">
                                            @include('admin.partials.icon', ['name' => 'check', 'size' => 16])<span class="ms-1">Approve</span>
                                        </button>
                                    @endif
                                </form>
                                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" data-confirm="Delete this review? This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete review">
                                        @include('admin.partials.icon', ['name' => 'trash', 'size' => 16])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                @include('admin.partials.icon', ['name' => 'star', 'size' => 40])
                                <div>
                                    @if($search !== '')
                                        No review matches "{{ $search }}".
                                    @elseif($status === 'pending')
                                        Nothing waiting for approval.
                                    @else
                                        No reviews yet. They appear here once customers rate a product.
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reviews->hasPages())
        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="small text-secondary">{{ $reviews->firstItem() }} to {{ $reviews->lastItem() }} of {{ number_format($reviews->total()) }}</span>
            {{ $reviews->onEachSide(1)->links() }}
        </div>
    @endif
</div>
@endsection
