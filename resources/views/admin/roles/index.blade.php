@extends('admin.layout')

@section('title', 'Roles')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Roles</h1>
            <div class="text-secondary mt-1">A role decides which admin sections staff can open. Owners always see everything.</div>
        </div>
        <div class="col-12 col-md-auto">
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary w-100">
                @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add role</span>
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Role</th>
                    <th class="num">Permissions</th>
                    <th class="num">Staff</th>
                    <th>Updated</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($roles as $role)
                    <tr>
                        <td style="min-width:160px"><a href="{{ route('admin.roles.edit', $role) }}" class="fw-semibold">{{ $role->name }}</a></td>
                        <td class="num">{{ $role->permissions_count }}</td>
                        <td class="num">{{ $role->users_count }}</td>
                        <td class="text-nowrap text-secondary">{{ $role->updated_at->format('d M Y, h:i A') }}</td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $role->name }}">
                                    @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                </a>
                                @if($role->users_count === 0)
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Delete the {{ $role->name }} role? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $role->name }}">
                                            @include('admin.partials.icon', ['name' => 'trash', 'size' => 16])
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                @include('admin.partials.icon', ['name' => 'shield', 'size' => 40])
                                <div>No roles yet. Create one, for example "Call center" or "Packing".</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
