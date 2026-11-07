@extends('admin.layout')

@php
    $title = $brand->exists ? 'Edit '.$brand->name : 'Add brand';
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.brands.index') }}" class="text-reset">Brands</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate" style="max-width:240px">{{ $brand->exists ? $brand->name : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title text-break-all">{{ $title }}</h1>
</div>

<form method="POST" action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" enctype="multipart/form-data" class="form-narrow">
    @csrf
    @if($brand->exists) @method('PUT') @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label required" for="name">Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $brand->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="120" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="slug">URL slug</label>
                    <input type="text" id="slug" name="slug" value="{{ old('slug', $brand->slug) }}" class="form-control @error('slug') is-invalid @enderror" maxlength="140" placeholder="Made from the name if left empty">
                    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="logo">Logo</label>
                    <div class="d-flex flex-wrap align-items-start gap-3">
                        <img src="{{ $brand->logo ? asset($brand->logo) : '' }}" alt="" id="logo-preview" class="image-preview brand-logo" @if(! $brand->logo) hidden @endif>
                        <div class="flex-grow-1" style="min-width:0">
                            <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp" class="form-control @error('logo') is-invalid @enderror" data-preview="#logo-preview">
                            @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">PNG or WebP with a transparent background works best. Up to 4 MB.</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="sort_order">Sort order</label>
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $brand->sort_order) }}" class="form-control @error('sort_order') is-invalid @enderror" min="0" step="1" inputmode="numeric">
                    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active))>
                        <span class="form-check-label">Show in the shop</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">{{ $brand->exists ? 'Save brand' : 'Add brand' }}</button>
        <a href="{{ route('admin.brands.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection
