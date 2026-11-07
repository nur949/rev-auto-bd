@extends('admin.layout')

@php
    $editing = $user->exists;
    $isSelf = $editing && $user->is(auth()->user());
    $title = $editing ? 'Edit '.$user->name : 'Add staff';
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.users.index') }}" class="text-reset">Staff</a>
    <span aria-hidden="true">/</span>
    <span class="text-truncate">{{ $editing ? $user->name : 'New' }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title">{{ $title }}</h1>
</div>

<form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" novalidate>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="name">Name</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="120" required autocomplete="off">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="phone">Phone</label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" maxlength="20" inputmode="tel" autocomplete="off">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="email">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" maxlength="190" required autocomplete="off">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">They sign in with this email.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label {{ $editing ? '' : 'required' }}" for="password">{{ $editing ? 'New password' : 'Password' }}</label>
                            <div class="input-group">
                                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" @required(! $editing)>
                                <button type="button" class="btn btn-outline-secondary" data-password-toggle="#password" aria-pressed="false">Show</button>
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-hint">{{ $editing ? 'Leave empty to keep the current password. ' : '' }}At least 8 characters with upper and lower case letters, a number and a symbol.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label {{ $editing ? '' : 'required' }}" for="password_confirmation">Repeat password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" @required(! $editing)>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    @if($user->is_admin)
                        <div class="mb-3">
                            <div class="form-label">Access</div>
                            <span class="badge bg-dark-lt">Owner</span>
                            <div class="form-hint mt-2">Owners can open every section. Owner access cannot be changed here.</div>
                        </div>
                    @elseif($isSelf)
                        <div class="mb-3">
                            <div class="form-label">Role</div>
                            <div>{{ $user->role?->name ?? '-' }}</div>
                            <div class="form-hint">Another staff member with access to Staff has to change your role.</div>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label required" for="role_id">Role</label>
                            <select id="role_id" name="role_id" class="form-select @error('role_id') is-invalid @enderror" required>
                                <option value="">Choose a role</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" @selected((string) old('role_id', $user->role_id) === (string) $role->id)>{{ $role->name }}</option>
                                @endforeach
                            </select>
                            @error('role_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-hint">
                                The role decides which sections they see.
                                <a href="{{ route('admin.roles.index') }}">Manage roles</a>
                            </div>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary w-100">{{ $editing ? 'Save changes' : 'Add staff member' }}</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
