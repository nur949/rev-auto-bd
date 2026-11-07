@extends('admin.layout')

@php
    $title = $category->exists ? 'Edit '.$category->name : 'Add category';
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.categories.index') }}" class="text-reset">Categories</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate" style="max-width:240px">{{ $category->exists ? $category->name : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title text-break-all">{{ $title }}</h1>
</div>

<form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data">
    @csrf
    @if($category->exists) @method('PUT') @endif

    <div class="row row-cards">
        <div class="col-12 col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="name">Name</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $category->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="120" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="slug">URL slug</label>
                            <input type="text" id="slug" name="slug" value="{{ old('slug', $category->slug) }}" class="form-control @error('slug') is-invalid @enderror" maxlength="140" placeholder="Made from the name if left empty">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="parent_id">Parent category</label>
                            <select id="parent_id" name="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                                <option value="">None, top level</option>
                                @foreach($parents as $parent)
                                    <option value="{{ $parent->id }}" @selected((int) old('parent_id', $category->parent_id) === $parent->id)>{{ str_repeat('- ', $parent->depth).$parent->name }}</option>
                                @endforeach
                            </select>
                            @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="sort_order">Sort order</label>
                            <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}" class="form-control @error('sort_order') is-invalid @enderror" min="0" step="1" inputmode="numeric">
                            @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="icon">Icon key</label>
                            <input type="text" id="icon" name="icon" value="{{ old('icon', $category->icon) }}" class="form-control @error('icon') is-invalid @enderror" maxlength="40" placeholder="car">
                            @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Images</h2></div>
                <div class="card-body">
                    <div class="mb-4">
                        <label class="form-label" for="image">Thumbnail</label>
                        <div class="d-flex flex-wrap align-items-start gap-3">
                            <img src="{{ $category->image ? asset($category->image) : '' }}" alt="" id="image-preview" class="image-preview" @if(! $category->image) hidden @endif>
                            <div class="flex-grow-1" style="min-width:0">
                                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror" data-preview="#image-preview">
                                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-hint">Square image shown in category lists. JPG, PNG or WebP up to 4 MB.</div>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="banner">Banner</label>
                        <img src="{{ $category->banner ? asset($category->banner) : '' }}" alt="" id="banner-preview" class="image-preview wide d-block mb-2" @if(! $category->banner) hidden @endif>
                        <input type="file" id="banner" name="banner" accept="image/jpeg,image/png,image/webp" class="form-control @error('banner') is-invalid @enderror" data-preview="#banner-preview">
                        @error('banner')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Wide image at the top of the category page. JPG, PNG or WebP up to 4 MB.</div>
                        @if($category->banner)
                            <input type="hidden" name="remove_banner" value="0">
                            <label class="form-check mt-2 mb-0">
                                <input class="form-check-input" type="checkbox" name="remove_banner" value="1" @checked(old('remove_banner'))>
                                <span class="form-check-label">Remove the current banner</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Visibility</h2></div>
                <div class="card-body">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))>
                        <span class="form-check-label">Show in the shop</span>
                    </label>
                    <input type="hidden" name="is_featured" value="0">
                    <label class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $category->is_featured))>
                        <span class="form-check-label">Featured on the home page</span>
                    </label>
                </div>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">{{ $category->exists ? 'Save category' : 'Add category' }}</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection
