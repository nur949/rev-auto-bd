@extends('admin.layout')

@php
    use App\Http\Controllers\Admin\ProductController;
    use App\Support\Money;

    $hasFilters = array_filter($filters) !== [];
@endphp

@section('title', 'Products')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Products <span class="text-secondary fw-normal ms-1">{{ number_format($products->total()) }}</span></h1>
        </div>
        <div class="col-12 col-md-auto">
            <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
                @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add product</span>
            </a>
        </div>
    </div>
</div>

<form method="GET" class="card card-body mb-3" role="search">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4">
            <label class="form-label" for="product-search">Search</label>
            <input type="search" id="product-search" name="q" value="{{ $filters['search'] }}" class="form-control" placeholder="Name or SKU">
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="filter-category">Category</label>
            <select id="filter-category" name="category" class="form-select">
                <option value="">All</option>
                @foreach($categories as $option)
                    <option value="{{ $option['id'] }}" @selected($filters['categoryId'] === $option['id'])>{{ str_repeat('- ', $option['depth']).$option['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="filter-brand">Brand</label>
            <select id="filter-brand" name="brand" class="form-select">
                <option value="">All</option>
                @foreach($brands as $brand)
                    <option value="{{ $brand->id }}" @selected($filters['brandId'] === $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="filter-stock">Stock</label>
            <select id="filter-stock" name="stock" class="form-select">
                <option value="">Any</option>
                <option value="low" @selected($filters['stock'] === 'low')>Low ({{ ProductController::LOW_STOCK }} or less)</option>
                <option value="out" @selected($filters['stock'] === 'out')>Out of stock</option>
            </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="filter-status">Status</label>
            <select id="filter-status" name="status" class="form-select">
                <option value="">Any</option>
                <option value="active" @selected($filters['status'] === 'active')>Active</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>Hidden</option>
            </select>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary" type="submit">Apply filters</button>
            @if($hasFilters)
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Clear</a>
            @endif
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th class="w-1"><span class="visually-hidden">Image</span></th>
                    <th>Product</th>
                    <th>Category</th>
                    <th class="num">Price</th>
                    <th class="num">Stock</th>
                    <th>Status</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            @if($product->image)
                                <img src="{{ asset($product->image) }}" alt="" class="table-img" loading="lazy">
                            @else
                                <span class="table-img d-inline-block"></span>
                            @endif
                        </td>
                        <td style="min-width:220px">
                            <a href="{{ route('admin.products.edit', $product) }}" class="fw-semibold text-reset text-break-all">{{ $product->name }}</a>
                            <div class="order-meta">SKU {{ $product->sku }}</div>
                        </td>
                        <td class="text-nowrap">
                            <div>{{ $product->category?->name ?? 'None' }}</div>
                            @if($product->brand)
                                <div class="order-meta">{{ $product->brand->name }}</div>
                            @endif
                        </td>
                        <td class="num">
                            @if($product->sale_price)
                                <div class="fw-semibold">{{ Money::bdt($product->sale_price) }}</div>
                                <div class="order-meta"><s>{{ Money::bdt($product->regular_price) }}</s></div>
                            @else
                                <div class="fw-semibold">{{ Money::bdt($product->regular_price) }}</div>
                            @endif
                        </td>
                        <td class="num">
                            <span class="{{ $product->stock === 0 ? 'text-danger fw-semibold' : ($product->stock <= ProductController::LOW_STOCK ? 'text-warning fw-semibold' : '') }}">{{ number_format($product->stock) }}</span>
                        </td>
                        <td>
                            @if($product->is_active)
                                <span class="badge bg-green-lt">Active</span>
                            @else
                                <span class="badge bg-secondary-lt">Hidden</span>
                            @endif
                            @if($product->is_featured)
                                <div class="order-meta mt-1">Featured</div>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $product->name }}">
                                    @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                </a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Delete {{ $product->name }}? Its images and reviews go too. Past orders keep their copy. This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $product->name }}">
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
                                @include('admin.partials.icon', ['name' => 'box', 'size' => 40])
                                <div>{{ $hasFilters ? 'No product matches these filters.' : 'No products yet. Add the first one to start selling.' }}</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())
        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="small text-secondary">{{ $products->firstItem() }} to {{ $products->lastItem() }} of {{ number_format($products->total()) }}</span>
            {{ $products->onEachSide(1)->links() }}
        </div>
    @endif
</div>
@endsection
