@extends('admin.layout')

@php
    use App\Enums\BannerPlacement;

    $hints = [
        BannerPlacement::Hero->value => 'Full width slider at the top of the home page. Lower sort numbers show first.',
        BannerPlacement::Category->value => 'Promo tiles on the home page, each linked to a category.',
    ];
@endphp

@section('title', 'Banners')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Banners <span class="text-secondary fw-normal ms-1">{{ $banners->sum(fn ($rows) => $rows->count()) }}</span></h1>
        </div>
        <div class="col-12 col-md-auto">
            <a href="{{ route('admin.banners.create') }}" class="btn btn-primary">
                @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add banner</span>
            </a>
        </div>
    </div>
</div>

@foreach(BannerPlacement::cases() as $placement)
    @php $rows = $banners->get($placement->value, collect()); @endphp
    <div class="card mb-3">
        <div class="card-header flex-wrap gap-2">
            <div class="me-auto">
                <h2 class="card-title">{{ $placement->label() }} <span class="text-secondary fw-normal ms-1">{{ $rows->count() }}</span></h2>
                <div class="text-secondary small mt-1">{{ $hints[$placement->value] }}</div>
            </div>
            <a href="{{ route('admin.banners.create', ['placement' => $placement->value]) }}" class="btn btn-sm btn-outline-secondary">
                @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add {{ strtolower($placement->label()) }}</span>
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th class="w-1"><span class="visually-hidden">Image</span></th>
                        <th>Title</th>
                        <th class="num">Sort</th>
                        <th>Status</th>
                        <th class="w-1"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $banner)
                        <tr>
                            <td>
                                <img src="{{ asset($banner->image) }}" alt="" class="banner-thumb {{ $placement === BannerPlacement::Hero ? 'is-hero' : 'is-promo' }}" loading="lazy">
                            </td>
                            <td style="min-width:200px">
                                <a href="{{ route('admin.banners.edit', $banner) }}" class="fw-semibold text-reset text-break-all">{{ $banner->title }}</a>
                                @if($banner->category)
                                    <div class="order-meta">Category: <strong>{{ $banner->category->name }}</strong></div>
                                @endif
                                <div class="order-meta text-break-all">{{ $banner->link ?: 'No link' }}</div>
                                <div class="order-meta">{{ $banner->mobile_image ? 'Has a mobile image' : 'Same image on mobile' }}</div>
                            </td>
                            <td class="num">{{ $banner->sort_order }}</td>
                            <td>
                                @if($banner->is_active)
                                    <span class="badge bg-green-lt">Active</span>
                                @else
                                    <span class="badge bg-secondary-lt">Hidden</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $banner->title }}">
                                        @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                    </a>
                                    <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" data-confirm="Delete the banner {{ $banner->title }}? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $banner->title }}">
                                            @include('admin.partials.icon', ['name' => 'trash', 'size' => 16])
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    @include('admin.partials.icon', ['name' => 'photo', 'size' => 40])
                                    <div>Nothing here yet. {{ $placement === BannerPlacement::Hero ? 'The home page shows no slider until you add one.' : 'Add a promo to point shoppers at a category.' }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endforeach
@endsection
