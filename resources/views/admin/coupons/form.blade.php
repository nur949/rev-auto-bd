@extends('admin.layout')

@php
    use App\Models\Coupon;

    $editing = $coupon->exists;
    $title = $editing ? 'Edit coupon '.$coupon->code : 'Add coupon';
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.coupons.index') }}" class="text-reset">Coupons</a>
    <span aria-hidden="true">/</span>
    <span>{{ $editing ? $coupon->code : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title">{{ $title }}</h1>
</div>

<form method="POST" action="{{ $editing ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="is_active" value="0">

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="code">Code</label>
                            <input type="text" id="code" name="code" value="{{ old('code', $coupon->code) }}" class="form-control text-uppercase font-monospace @error('code') is-invalid @enderror" maxlength="40" required autocomplete="off" placeholder="EID500">
                            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Letters, numbers, dashes and underscores. Saved in capitals.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="type">Discount type</label>
                            <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                                <option value="{{ Coupon::TYPE_FIXED }}" @selected(old('type', $coupon->type) === Coupon::TYPE_FIXED)>Fixed amount in taka</option>
                                <option value="{{ Coupon::TYPE_PERCENT }}" @selected(old('type', $coupon->type) === Coupon::TYPE_PERCENT)>Percent of subtotal</option>
                            </select>
                            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="value">Discount</label>
                            <input type="number" id="value" name="value" value="{{ old('value', $coupon->value) }}" class="form-control @error('value') is-invalid @enderror" min="1" step="1" inputmode="numeric" required>
                            @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Taka for a fixed discount, 1 to 100 for a percent.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="min_order">Minimum subtotal</label>
                            <input type="number" id="min_order" name="min_order" value="{{ old('min_order', $coupon->min_order) }}" class="form-control @error('min_order') is-invalid @enderror" min="0" step="1" inputmode="numeric" placeholder="0">
                            @error('min_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">Leave empty to allow any order.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="expires_at">Last day</label>
                            <input type="date" id="expires_at" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d')) }}" class="form-control @error('expires_at') is-invalid @enderror">
                            @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">The code works until the end of this day. Leave empty for no end date.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <label class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))>
                        <span class="form-check-label">Customers can use this code</span>
                    </label>
                    <button type="submit" class="btn btn-primary w-100">{{ $editing ? 'Save coupon' : 'Create coupon' }}</button>
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
