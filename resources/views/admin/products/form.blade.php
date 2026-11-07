@extends('admin.layout')

@php
    $title = $product->exists ? 'Edit '.$product->name : 'Add product';
    $gallery = $product->exists ? $product->images : collect();
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.products.index') }}" class="text-reset">Products</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate" style="max-width:240px">{{ $product->exists ? $product->name : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title text-break-all">{{ $title }}</h1>
            @if($product->exists)
                <div class="text-secondary mt-1">Last saved {{ $product->updated_at?->format('d M Y, h:i A') }}</div>
            @endif
        </div>
        @if($product->exists)
            <div class="col-12 col-md-auto">
                <a href="{{ url('/product/'.$product->slug) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                    @include('admin.partials.icon', ['name' => 'external', 'size' => 16])<span class="ms-1">View in shop</span>
                </a>
            </div>
        @endif
    </div>
</div>

<form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" id="product-form">
    @csrf
    @if($product->exists) @method('PUT') @endif

    <div class="row row-cards">
        <div class="col-12 col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Details</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="name">Name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="255" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="subtitle">Subtitle</label>
                        <input type="text" id="subtitle" name="subtitle" value="{{ old('subtitle', $product->subtitle) }}" class="form-control @error('subtitle') is-invalid @enderror" maxlength="255" placeholder="4 litre, fully synthetic">
                        @error('subtitle')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Short line shown under the name on product cards.</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="sku">SKU</label>
                            <input type="text" id="sku" name="sku" value="{{ old('sku', $product->sku) }}" class="form-control @error('sku') is-invalid @enderror" maxlength="60" required>
                            @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="slug">URL slug</label>
                            <input type="text" id="slug" name="slug" value="{{ old('slug', $product->slug) }}" class="form-control @error('slug') is-invalid @enderror" maxlength="255" placeholder="Made from the name if left empty">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="short_description">Short description</label>
                        <textarea id="short_description" name="short_description" rows="3" class="form-control @error('short_description') is-invalid @enderror">{{ old('short_description', $product->short_description) }}</textarea>
                        @error('short_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="description">Full description</label>
                        <textarea id="description" name="description" rows="10" class="form-control font-monospace @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Shown on the product page. Basic HTML such as paragraphs and lists is allowed.</div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Price and stock</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label required" for="regular_price">Regular price (taka)</label>
                            <input type="number" id="regular_price" name="regular_price" value="{{ old('regular_price', $product->regular_price) }}" class="form-control @error('regular_price') is-invalid @enderror" min="1" step="1" inputmode="numeric" required>
                            @error('regular_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="sale_price">Sale price (taka)</label>
                            <input type="number" id="sale_price" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" class="form-control @error('sale_price') is-invalid @enderror" min="1" step="1" inputmode="numeric">
                            @error('sale_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Leave empty when not on sale.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label required" for="stock">Stock</label>
                            <input type="number" id="stock" name="stock" value="{{ old('stock', $product->stock) }}" class="form-control @error('stock') is-invalid @enderror" min="0" step="1" inputmode="numeric" required>
                            @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Images and video</h2></div>
                <div class="card-body">
                    <div class="mb-4">
                        <label class="form-label {{ $product->exists ? '' : 'required' }}" for="image">Main image</label>
                        <div class="d-flex flex-wrap align-items-start gap-3">
                            <img src="{{ $product->image ? asset($product->image) : '' }}" alt="" id="image-preview" class="image-preview" @if(! $product->image) hidden @endif>
                            <div class="flex-grow-1" style="min-width:0">
                                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror" data-preview="#image-preview" @if(! $product->exists) required @endif>
                                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-hint">JPG, PNG or WebP up to 4 MB. Square images look best on product cards.{{ $product->exists ? ' Pick a file only to replace the current image.' : '' }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="gallery">Gallery</label>
                        @if($gallery->isNotEmpty())
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                @foreach($gallery as $image)
                                    <div class="gallery-thumb">
                                        <img src="{{ asset($image->path) }}" alt="" class="image-preview" loading="lazy">
                                        <button type="submit" form="delete-image-{{ $image->id }}" class="btn btn-sm btn-icon btn-danger remove" aria-label="Remove gallery image {{ $loop->iteration }}">
                                            @include('admin.partials.icon', ['name' => 'x', 'size' => 14])
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @if($gallery->count() < $maxGallery)
                            <input type="file" id="gallery" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control @error('gallery') is-invalid @enderror @error('gallery.*') is-invalid @enderror">
                            @error('gallery')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @error('gallery.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Up to {{ $maxGallery }} images in total, {{ $maxGallery - $gallery->count() }} more can be added. Select several files at once.</div>
                        @else
                            <div class="form-hint">The gallery is full. Remove an image to add another.</div>
                        @endif
                    </div>

                    <div>
                        <label class="form-label" for="video_url">Video link</label>
                        <input type="url" id="video_url" name="video_url" value="{{ old('video_url', $product->video_url) }}" class="form-control @error('video_url') is-invalid @enderror" maxlength="500" placeholder="https://www.youtube.com/watch?v=...">
                        @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">YouTube link or a direct MP4 link. Shown in the product page gallery.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Organise</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="category_id">Category</label>
                        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="">Choose a category</option>
                            @foreach($categories as $option)
                                <option value="{{ $option['id'] }}" @selected((int) old('category_id', $product->category_id) === $option['id'])>{{ str_repeat('- ', $option['depth']).$option['name'] }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="brand_id">Brand</label>
                        <select id="brand_id" name="brand_id" class="form-select @error('brand_id') is-invalid @enderror">
                            <option value="">No brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" @selected((int) old('brand_id', $product->brand_id) === $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                        @error('brand_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="badge">Badge</label>
                        <input type="text" id="badge" name="badge" value="{{ old('badge', $product->badge) }}" class="form-control @error('badge') is-invalid @enderror" maxlength="30" placeholder="New, Sale, Best seller">
                        @error('badge')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Small label on the product card image.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="colors">Colors</label>
                        <input type="text" id="colors" name="colors" value="{{ old('colors', implode(', ', $product->colors ?? [])) }}" class="form-control @error('colors') is-invalid @enderror" maxlength="500" placeholder="Black, Red, Silver">
                        @error('colors')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="sizes">Sizes</label>
                        <input type="text" id="sizes" name="sizes" value="{{ old('sizes', implode(', ', $product->sizes ?? [])) }}" class="form-control @error('sizes') is-invalid @enderror" maxlength="500" placeholder="1 L, 4 L">
                        @error('sizes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Separate with commas. Up to 20 each.</div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Visibility</h2></div>
                <div class="card-body">
                    <input type="hidden" name="is_active" value="0">
                    <label class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))>
                        <span class="form-check-label">Show in the shop</span>
                    </label>
                    <input type="hidden" name="is_featured" value="0">
                    <label class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))>
                        <span class="form-check-label">Featured on the home page</span>
                    </label>
                </div>
            </div>

            <div class="card mb-3" role="group" aria-labelledby="flags-title">
                <div class="card-header"><h2 class="card-title" id="flags-title">Shop sections</h2></div>
                <div class="card-body">
                    <div class="form-hint mt-0 mb-2">Pick the storefront sections this product appears in.</div>
                    @foreach($flags as $flag => $label)
                        <input type="hidden" name="{{ $flag }}" value="0">
                        <label class="form-check {{ $loop->last ? 'mb-0' : '' }}">
                            <input class="form-check-input" type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $product->{$flag}))>
                            <span class="form-check-label">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">{{ $product->exists ? 'Save product' : 'Add product' }}</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>

@foreach($gallery as $image)
    <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" id="delete-image-{{ $image->id }}" data-confirm="Remove this gallery image? This cannot be undone." hidden>
        @csrf
        @method('DELETE')
    </form>
@endforeach
@endsection
