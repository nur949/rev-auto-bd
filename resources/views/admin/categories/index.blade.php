@extends('admin.layout')

@section('title', 'Categories')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Categories <span class="text-secondary fw-normal ms-1">{{ $categories->count() }}</span></h1>
            <div class="text-secondary mt-1">Sub categories sit under their parent. Lower sort numbers show first.</div>
        </div>
        <div class="col-12 col-md-auto">
            <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
                @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add category</span>
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th class="w-1"><span class="visually-hidden">Image</span></th>
                    <th>Category</th>
                    <th class="num">Products</th>
                    <th class="num">Sort</th>
                    <th>Status</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td>
                            @if($category->image)
                                <img src="{{ asset($category->image) }}" alt="" class="table-img" loading="lazy">
                            @else
                                <span class="table-img d-inline-block"></span>
                            @endif
                        </td>
                        <td style="min-width:200px">
                            <div class="category-name" style="--depth: {{ $category->depth }}">
                                @if($category->depth > 0)<span class="text-secondary" aria-hidden="true">&#8627;</span>@endif
                                <a href="{{ route('admin.categories.edit', $category) }}" class="fw-semibold text-reset text-break-all">{{ $category->name }}</a>
                                <div class="order-meta">/{{ $category->slug }}{{ $category->icon ? ', icon '.$category->icon : '' }}</div>
                            </div>
                        </td>
                        <td class="num">
                            @if($category->products_count)
                                <a href="{{ route('admin.products.index', ['category' => $category->id]) }}">{{ number_format($category->products_count) }}</a>
                            @else
                                <span class="text-secondary">0</span>
                            @endif
                        </td>
                        <td class="num">{{ $category->sort_order }}</td>
                        <td>
                            @if($category->is_active)
                                <span class="badge bg-green-lt">Active</span>
                            @else
                                <span class="badge bg-secondary-lt">Hidden</span>
                            @endif
                            @if($category->is_featured)
                                <div class="order-meta mt-1">Featured</div>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $category->name }}">
                                    @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                </a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete the {{ $category->name }} category? This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $category->name }}">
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
                                @include('admin.partials.icon', ['name' => 'grid', 'size' => 40])
                                <div>No categories yet. Products need one, so add a category first.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
