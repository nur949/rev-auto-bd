@extends('admin.layout')

@php
    use App\Support\Money;
@endphp

@section('title', 'Landing pages')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Landing pages <span class="text-secondary fw-normal ms-1">{{ number_format($pages->total()) }}</span></h1>
            <div class="text-secondary mt-1">Single offer pages for ads, with the order form on the page.</div>
        </div>
        <div class="col-12 col-md-auto">
            <a href="{{ route('admin.landing.create') }}" class="btn btn-primary w-100">
                @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add landing page</span>
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Page</th>
                    <th>Selling</th>
                    <th class="num">Price or goal</th>
                    <th class="num">Views</th>
                    <th>Status</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($pages as $page)
                    @php $link = url('/lp/'.$page->slug); @endphp
                    <tr>
                        <td style="min-width:220px">
                            <a href="{{ route('admin.landing.edit', $page) }}" class="fw-semibold text-break-all">{{ $page->title }}</a>
                            <div class="order-meta d-flex flex-wrap align-items-center gap-2">
                                <span class="text-break-all">/lp/{{ $page->slug }}</span>
                                <button type="button" class="btn btn-sm btn-ghost-secondary p-1" data-copy="{{ $link }}" aria-label="Copy public link">Copy</button>
                            </div>
                        </td>
                        <td style="min-width:160px">
                            @if($page->isDonation())
                                <span class="badge bg-azure-lt">Donation</span>
                            @else
                                <span class="text-break-all">{{ $page->product?->name ?? 'Product removed' }}</span>
                            @endif
                        </td>
                        <td class="num">
                            @if($page->isDonation())
                                {{ Money::bdt($page->raised_amount) }}
                                @if($page->goal_amount)<div class="order-meta">of {{ Money::bdt($page->goal_amount) }}</div>@endif
                            @else
                                {{ Money::bdt($page->price) }}
                            @endif
                        </td>
                        <td class="num">{{ number_format($page->views) }}</td>
                        <td>
                            @if($page->is_active)
                                <span class="badge bg-green-lt">Live</span>
                            @else
                                <span class="badge bg-secondary-lt">Off</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary text-nowrap">
                                    @include('admin.partials.icon', ['name' => 'external', 'size' => 16])<span class="ms-1">Public link</span>
                                </a>
                                <a href="{{ route('admin.landing.edit', $page) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $page->title }}">
                                    @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                </a>
                                <form method="POST" action="{{ route('admin.landing.destroy', $page) }}" data-confirm="Delete the landing page {{ $page->title }}? Ads pointing to it will show a missing page. This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $page->title }}">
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
                                @include('admin.partials.icon', ['name' => 'layout', 'size' => 40])
                                <div>No landing pages yet. Make one for the product you run ads for.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($pages->hasPages())
        <div class="card-footer d-flex justify-content-end">
            {{ $pages->onEachSide(1)->links() }}
        </div>
    @endif
</div>
@endsection
