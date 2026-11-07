@extends('admin.layout')

@section('title', 'Pages')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">Pages</h1>
            <div class="text-secondary mt-1">Text pages such as delivery policy, returns and terms.</div>
        </div>
        <div class="col-12 col-md-auto">
            <a href="{{ route('admin.pages.create') }}" class="btn btn-primary w-100">
                @include('admin.partials.icon', ['name' => 'plus', 'size' => 16])<span class="ms-1">Add page</span>
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Address</th>
                    <th>Footer</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($pages as $page)
                    <tr>
                        <td style="min-width:180px"><a href="{{ route('admin.pages.edit', $page) }}" class="fw-semibold text-break-all">{{ $page->title }}</a></td>
                        <td class="text-secondary text-break-all" style="min-width:140px">/{{ $page->slug }}</td>
                        <td>{{ $page->show_in_footer ? 'Shown' : 'Hidden' }}</td>
                        <td>
                            @if($page->is_active)
                                <span class="badge bg-green-lt">Published</span>
                            @else
                                <span class="badge bg-secondary-lt">Draft</span>
                            @endif
                        </td>
                        <td class="text-nowrap text-secondary">{{ $page->updated_at->format('d M Y, h:i A') }}</td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.pages.edit', $page) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $page->title }}">
                                    @include('admin.partials.icon', ['name' => 'edit', 'size' => 16])
                                </a>
                                <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" data-confirm="Delete the page {{ $page->title }}? This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $page->title }}">
                                        @include('admin.partials.icon', ['name' => 'trash', 'size' => 16])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                @include('admin.partials.icon', ['name' => 'file', 'size' => 40])
                                <div>No pages yet. Start with your delivery and return policy.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($pages->hasPages())
        <div class="card-footer d-flex justify-content-end">
            {{ $pages->onEachSide(1)->links() }}
        </div>
    @endif
</div>
@endsection
