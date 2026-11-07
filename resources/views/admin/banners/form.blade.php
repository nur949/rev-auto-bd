@extends('admin.layout')

@php
    use App\Enums\BannerPlacement;

    $title = $banner->exists ? 'Edit banner' : 'Add banner';
    $placement = BannerPlacement::tryFrom((string) old('placement', $banner->placement?->value)) ?? BannerPlacement::Hero;
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.banners.index') }}" class="text-reset">Banners</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate" style="max-width:240px">{{ $banner->exists ? $banner->title : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title">{{ $title }}</h1>
</div>

<form method="POST" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" enctype="multipart/form-data">
    @csrf
    @if($banner->exists) @method('PUT') @endif

    <div class="row row-cards">
        <div class="col-12 col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="placement">Placement</label>
                            <select id="placement" name="placement" class="form-select @error('placement') is-invalid @enderror" required>
                                @foreach(BannerPlacement::cases() as $case)
                                    <option value="{{ $case->value }}" @selected($placement === $case)>{{ $case->label() }}</option>
                                @endforeach
                            </select>
                            @error('placement')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="category_id">Category</label>
                            <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                                <option value="">None</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((int) old('category_id', $banner->category_id) === $category->id)>{{ $category->parent_id ? '- ' : '' }}{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Needed for category promos. Ignored on the home slider.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="title">Title</label>
                            <input type="text" id="title" name="title" value="{{ old('title', $banner->title) }}" class="form-control @error('title') is-invalid @enderror" maxlength="160" required>
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Used as the image description for screen readers and search engines.</div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label" for="link">Link</label>
                            <input type="text" id="link" name="link" value="{{ old('link', $banner->link) }}" class="form-control @error('link') is-invalid @enderror" maxlength="255" placeholder="/category/engine-oil">
                            @error('link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Starts with / for a page in this shop, or a full https:// address.</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="sort_order">Sort order</label>
                            <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $banner->sort_order) }}" class="form-control @error('sort_order') is-invalid @enderror" min="0" step="1" inputmode="numeric">
                            @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Images</h2></div>
                <div class="card-body">
                    <div class="mb-4">
                        <label class="form-label {{ $banner->exists ? '' : 'required' }}" for="image">Desktop image</label>
                        <img src="{{ $banner->image ? asset($banner->image) : '' }}" alt="" id="image-preview" class="image-preview wide d-block mb-2" @if(! $banner->image) hidden @endif>
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror" data-preview="#image-preview" @if(! $banner->exists) required @endif>
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Home slider: at least 1200 px wide, 1950 x 784 recommended. Category promo: at least 600 px wide, 900 x 360 recommended. JPG, PNG or WebP up to 4 MB.</div>
                    </div>
                    <div>
                        <label class="form-label" for="mobile_image">Mobile image</label>
                        <img src="{{ $banner->mobile_image ? asset($banner->mobile_image) : '' }}" alt="" id="mobile-preview" class="image-preview d-block mb-2 banner-mobile-preview" @if(! $banner->mobile_image) hidden @endif>
                        <input type="file" id="mobile_image" name="mobile_image" accept="image/jpeg,image/png,image/webp" class="form-control @error('mobile_image') is-invalid @enderror" data-preview="#mobile-preview">
                        @error('mobile_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Optional. At least 600 px wide, up to 2 MB. Phones use the desktop image when this is empty.</div>
                        @if($banner->mobile_image)
                            <input type="hidden" name="remove_mobile_image" value="0">
                            <label class="form-check mt-2 mb-0">
                                <input class="form-check-input" type="checkbox" name="remove_mobile_image" value="1" @checked(old('remove_mobile_image'))>
                                <span class="form-check-label">Remove the mobile image</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active))>
                        <span class="form-check-label">Show on the home page</span>
                    </label>
                </div>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">{{ $banner->exists ? 'Save banner' : 'Add banner' }}</button>
                <a href="{{ route('admin.banners.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection
