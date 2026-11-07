@extends('admin.layout')

@php
    $me = auth()->user();
@endphp

@section('title', 'Staff')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Staff <span class="text-secondary fw-normal ms-1">{{ number_format($users->total()) }}</span></h1>
            <div class="text-secondary mt-1">People who can sign in to this admin. Shop customer accounts are not listed.</div>
        </div>
        <div class="col-12 col-md-auto">
            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="d-flex gap-2 flex-grow-1" role="search">
                    <label class="visually-hidden" for="user-search">Search staff</label>
                    <input type="search" id="user-search" name="q" value="{{ $search }}" class="form-control" placeholder="Name, email or phone" maxlength="100">
                    <button class="btn btn-outline-secondary" type="submit">Search</button>
                </form>
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                    @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add staff</span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Added</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    @php $canChange = ! $user->is_admin || $me->is_admin; @endphp
                    <tr>
                        <td style="min-width:160px">
                            <span class="fw-semibold">{{ $user->name }}</span>
                            @if($user->is($me))<span class="text-secondary small ms-1">(you)</span>@endif
                        </td>
                        <td class="text-break-all" style="min-width:180px">{{ $user->email }}</td>
                        <td class="text-nowrap">{{ $user->phone ?: '-' }}</td>
                        <td>
                            @if($user->is_admin)
                                <span class="badge bg-dark-lt">Owner</span>
                            @else
                                {{ $user->role?->name ?? '-' }}
                            @endif
                        </td>
                        <td class="text-nowrap text-secondary">{{ $user->created_at->format('d M Y') }}</td>
                        <td>
                            <div class="d-flex gap-1">
                                @if($canChange)
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $user->name }}">
                                        @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                    </a>
                                @endif
                                @if(! $user->is_admin && ! $user->is($me))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Remove {{ $user->name }}? They will no longer be able to sign in. This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Remove {{ $user->name }}">
                                            @include('admin.partials.icon', ['name' => 'trash', 'size' => 16])
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                @include('admin.partials.icon', ['name' => 'user', 'size' => 40])
                                <div>{{ $search !== '' ? 'No staff member matches "'.$search.'".' : 'No staff yet. Add someone and give them a role.' }}</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="card-footer d-flex justify-content-end">
            {{ $users->onEachSide(1)->links() }}
        </div>
    @endif
</div>
@endsection
