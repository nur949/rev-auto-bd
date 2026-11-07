@extends('admin.layout')

@php
    $editing = $page->exists;
    $title = $editing ? 'Edit '.$page->title : 'Add page';
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.pages.index') }}" class="text-reset">Pages</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate">{{ $editing ? $page->title : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title text-break-all">{{ $title }}</h1>
</div>

<form method="POST" action="{{ $editing ? route('admin.pages.update', $page) : route('admin.pages.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="show_in_footer" value="0">
    <input type="hidden" name="is_active" value="0">

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="title">Title</label>
                        <input type="text" id="title" name="title" value="{{ old('title', $page->title) }}" class="form-control @error('title') is-invalid @enderror" maxlength="150" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="content">Content</label>
                        <textarea id="content" name="content" rows="14" class="form-control @error('content') is-invalid @enderror" data-editor>{{ old('content', $page->content) }}</textarea>
                        @error('content')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="form-hint">Paste or drop images straight into the text. Scripts and styling from other sites are removed on save.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="slug">Address</label>
                        <div class="input-group">
                            <span class="input-group-text">/</span>
                            <input type="text" id="slug" name="slug" value="{{ old('slug', $page->slug) }}" class="form-control @error('slug') is-invalid @enderror" maxlength="160" placeholder="delivery-policy" autocomplete="off">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-hint">{{ $editing ? 'Changing it breaks links people already saved.' : 'Leave empty to build it from the title.' }} English letters, numbers and dashes.</div>
                    </div>
                    <label class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $page->is_active))>
                        <span class="form-check-label">Published</span>
                    </label>
                    <label class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer))>
                        <span class="form-check-label">Link in the site footer</span>
                    </label>
                    <button type="submit" class="btn btn-primary w-100">{{ $editing ? 'Save page' : 'Create page' }}</button>
                    <a href="{{ route('admin.pages.index') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>

@include('admin.partials.editor')
@endsection
