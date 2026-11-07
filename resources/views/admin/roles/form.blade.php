@extends('admin.layout')

@php
    $editing = $role->exists;
    $title = $editing ? 'Edit role '.$role->name : 'Add role';
    $checked = collect(old('permissions', $selected->all()))->map(fn ($id) => (int) $id);
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.roles.index') }}" class="text-reset">Roles</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate">{{ $editing ? $role->name : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title">{{ $title }}</h1>
</div>

<form method="POST" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">What this role can open</h2>
                        <div class="text-secondary small mt-1">Ticking an action also opens its section.</div>
                    </div>
                </div>
                <div class="list-group list-group-flush">
                    @foreach($groups as $module => $group)
                        @continue(! $group['section'] && $group['actions']->isEmpty())
                        <div class="list-group-item">
                            @if($group['section'])
                                <label class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input" name="permissions[]" value="{{ $group['section']->id }}" @checked($checked->contains($group['section']->id))>
                                    <span class="form-check-label fw-semibold">{{ $group['label'] }}</span>
                                </label>
                            @else
                                <div class="fw-semibold">{{ $group['label'] }}</div>
                            @endif
                            @if($group['actions']->isNotEmpty())
                                <div class="d-flex flex-wrap gap-3 mt-2 ps-4">
                                    @foreach($group['actions'] as $action)
                                        <label class="form-check mb-0">
                                            <input type="checkbox" class="form-check-input" name="permissions[]" value="{{ $action->id }}" @checked($checked->contains($action->id))>
                                            <span class="form-check-label">{{ Str::of($action->name)->after($module.'-')->replace('-', ' ')->ucfirst() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                @error('permissions')<div class="card-footer text-danger small">{{ $message }}</div>@enderror
                @error('permissions.*')<div class="card-footer text-danger small">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="name">Role name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $role->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="60" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ $editing ? 'Save role' : 'Create role' }}</button>
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
