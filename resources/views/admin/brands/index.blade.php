@extends('admin.layout')

@section('title', 'Brands')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Brands <span class="text-secondary fw-normal ms-1">{{ $brands->count() }}</span></h1>
        </div>
        <div class="col-12 col-md-auto">
            <a href="{{ route('admin.brands.create') }}" class="btn btn-primary">
                @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add brand</span>
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th class="w-1"><span class="visually-hidden">Logo</span></th>
                    <th>Brand</th>
                    <th class="num">Products</th>
                    <th class="num">Sort</th>
                    <th>Status</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($brands as $brand)
                    <tr>
                        <td>
                            @if($brand->logo)
                                <img src="{{ asset($brand->logo) }}" alt="" class="table-img brand-logo" loading="lazy">
                            @else
                                <span class="table-img d-inline-block"></span>
                            @endif
                        </td>
                        <td style="min-width:180px">
                            <a href="{{ route('admin.brands.edit', $brand) }}" class="fw-semibold text-reset text-break-all">{{ $brand->name }}</a>
                            <div class="order-meta">/{{ $brand->slug }}</div>
                        </td>
                        <td class="num">
                            @if($brand->products_count)
                                <a href="{{ route('admin.products.index', ['brand' => $brand->id]) }}">{{ number_format($brand->products_count) }}</a>
                            @else
                                <span class="text-secondary">0</span>
                            @endif
                        </td>
                        <td class="num">{{ $brand->sort_order }}</td>
                        <td>
                            @if($brand->is_active)
                                <span class="badge bg-green-lt">Active</span>
                            @else
                                <span class="badge bg-secondary-lt">Hidden</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.brands.edit', $brand) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $brand->name }}">
                                    @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                </a>
                                <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" data-confirm="Delete the {{ $brand->name }} brand?{{ $brand->products_count ? ' Its '.$brand->products_count.' products stay in the shop without a brand.' : '' }} This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $brand->name }}">
                                        @include('admin.partials.icon', ['name' => 'trash', 'size' => 16])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                @include('admin.partials.icon', ['name' => 'tag', 'size' => 40])
                                <div>No brands yet. Add the brands you stock so shoppers can filter by them.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
