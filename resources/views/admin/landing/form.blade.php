@extends('admin.layout')

@php
    use App\Models\LandingPage;
    use App\Support\Money;

    $editing = $page->exists;
    $title = $editing ? 'Edit '.$page->title : 'Add landing page';
    $type = old('type', $page->type);
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.landing.index') }}" class="text-reset">Landing pages</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate">{{ $editing ? $page->title : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title text-break-all">{{ $title }}</h1>
            @if($editing)
                <div class="text-secondary mt-1 text-break-all">/lp/{{ $page->slug }}, {{ number_format($page->views) }} views</div>
            @endif
        </div>
        @if($editing)
            <div class="col-12 col-md-auto">
                <a href="{{ url('/lp/'.$page->slug) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary w-100">
                    @include('admin.partials.icon', ['name' => 'external', 'size' => 16])<span class="ms-1">Public link</span>
                </a>
            </div>
        @endif
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.landing.update', $page) : route('admin.landing.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="is_active" value="0">

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label required" for="title">Internal name</label>
                            <input type="text" id="title" name="title" value="{{ old('title', $page->title) }}" class="form-control @error('title') is-invalid @enderror" maxlength="150" required>
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">{{ $editing ? 'The page address stays the same when you rename it.' : 'The page address is made from this name. Use English for a clean link.' }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="headline">Headline</label>
                            <input type="text" id="headline" name="headline" value="{{ old('headline', $page->headline) }}" class="form-control @error('headline') is-invalid @enderror" maxlength="255" required placeholder="১০০% অরিজিনাল পণ্য, আজই অর্ডার করুন">
                            @error('headline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="sub_headline">Line under the headline</label>
                            <input type="text" id="sub_headline" name="sub_headline" value="{{ old('sub_headline', $page->sub_headline) }}" class="form-control @error('sub_headline') is-invalid @enderror" maxlength="255" placeholder="সারা দেশে ক্যাশ অন ডেলিভারি">
                            @error('sub_headline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="video_url">YouTube video</label>
                            <input type="url" id="video_url" name="video_url" value="{{ old('video_url', $page->video_url) }}" class="form-control @error('video_url') is-invalid @enderror" maxlength="500" placeholder="https://www.youtube.com/watch?v=..." inputmode="url">
                            @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="features">Benefits, one per line</label>
                            <textarea id="features" name="features" rows="5" class="form-control @error('features') is-invalid @enderror" maxlength="3000" placeholder="১০০% অরিজিনাল পণ্যের নিশ্চয়তা&#10;পণ্য হাতে পেয়ে টাকা দিন&#10;৭ দিনের রিটার্ন সুবিধা">{{ old('features', $page->features) }}</textarea>
                            @error('features')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Shown as a checklist near the order button.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="content">Details</label>
                            <textarea id="content" name="content" rows="12" class="form-control @error('content') is-invalid @enderror" data-editor>{{ old('content', $page->content) }}</textarea>
                            @error('content')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <div class="form-hint">Paste or drop images straight into the text.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Donation pages only</h2>
                        <div class="text-secondary small mt-1">Ignored when the page sells a product.</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="goal_amount">Goal in taka</label>
                            <input type="number" id="goal_amount" name="goal_amount" value="{{ old('goal_amount', $page->goal_amount) }}" class="form-control @error('goal_amount') is-invalid @enderror" min="0" step="1" inputmode="numeric">
                            @error('goal_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="raised_amount">Raised so far</label>
                            <input type="number" id="raised_amount" name="raised_amount" value="{{ old('raised_amount', $page->raised_amount ?? 0) }}" class="form-control @error('raised_amount') is-invalid @enderror" min="0" step="1" inputmode="numeric">
                            @error('raised_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="preset_amounts">Suggested amounts</label>
                            <input type="text" id="preset_amounts" name="preset_amounts" value="{{ old('preset_amounts', $page->preset_amounts) }}" class="form-control @error('preset_amounts') is-invalid @enderror" maxlength="120" placeholder="100, 500, 1000, 2000" inputmode="numeric">
                            @error('preset_amounts')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Separate with commas.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="donor_count">Donors so far</label>
                            <input type="number" id="donor_count" name="donor_count" value="{{ old('donor_count', $page->donor_count ?? 0) }}" class="form-control @error('donor_count') is-invalid @enderror" min="0" step="1" inputmode="numeric">
                            @error('donor_count')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="type">Page type</label>
                        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                            <option value="{{ LandingPage::TYPE_PRODUCT }}" @selected($type === LandingPage::TYPE_PRODUCT)>Sell a product</option>
                            <option value="{{ LandingPage::TYPE_DONATION }}" @selected($type === LandingPage::TYPE_DONATION)>Collect donations</option>
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="product_id">Product</label>
                        <select id="product_id" name="product_id" class="form-select @error('product_id') is-invalid @enderror">
                            <option value="">Choose a product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" @selected((string) old('product_id', $page->product_id) === (string) $product->id)>{{ $product->name }}, {{ Money::bdt($product->price) }}</option>
                            @endforeach
                        </select>
                        @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Required for product pages. On a donation page its image is used as the banner.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="offer_price">Offer price</label>
                        <input type="number" id="offer_price" name="offer_price" value="{{ old('offer_price', $page->offer_price) }}" class="form-control @error('offer_price') is-invalid @enderror" min="0" step="1" inputmode="numeric">
                        @error('offer_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Leave empty to use the product price.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="cta_text">Order button text</label>
                        <input type="text" id="cta_text" name="cta_text" value="{{ old('cta_text', $page->cta_text ?? 'অর্ডার করতে চাই') }}" class="form-control @error('cta_text') is-invalid @enderror" maxlength="60">
                        @error('cta_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <label class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $page->is_active))>
                        <span class="form-check-label">Page is live</span>
                    </label>
                    <button type="submit" class="btn btn-primary w-100">{{ $editing ? 'Save landing page' : 'Create landing page' }}</button>
                    <a href="{{ route('admin.landing.index') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>

@include('admin.partials.editor')
@endsection
