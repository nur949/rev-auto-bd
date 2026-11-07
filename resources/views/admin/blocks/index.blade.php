@extends('admin.layout')

@section('title', 'IP and device block')

@section('content')
<div class="page-header mb-3">
    <h1 class="page-title">IP and device block</h1>
    <div class="text-secondary mt-1" style="max-width:70ch">Blocked visitors can still browse the shop but cannot place an order. Block a device when several honest people share one network, for example a mobile operator or an office.</div>
</div>

<div class="row row-cards">
    <div class="col-lg-4 order-lg-2">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Add a block</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.blocks.store') }}">
                    @csrf
                    <div class="mb-3">
                        <span class="form-label">Block by</span>
                        <div class="form-selectgroup w-100">
                            @foreach(['ip' => 'IP address', 'device' => 'Device ID'] as $value => $label)
                                <label class="form-selectgroup-item flex-fill">
                                    <input type="radio" name="type" value="{{ $value }}" class="form-selectgroup-input" @checked(old('type', 'ip') === $value)>
                                    <span class="form-selectgroup-label">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="value">Value</label>
                        <input type="text" id="value" name="value" value="{{ old('value') }}" class="form-control @error('value') is-invalid @enderror" maxlength="64" placeholder="103.120.45.10" required>
                        @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Copy it from the order page, under "Where it came from".</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="reason">Reason <span class="text-secondary fw-normal">(staff only)</span></label>
                        <input type="text" id="reason" name="reason" value="{{ old('reason') }}" class="form-control" maxlength="255" placeholder="Fake orders, never picks up">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Block</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8 order-lg-1">
        <div class="card">
            <div class="card-header flex-wrap gap-2">
                <nav class="status-tabs mb-0 border-0" aria-label="Block type">
                    <a href="{{ route('admin.blocks.index', array_filter(['q' => $search])) }}" class="{{ $type ? '' : 'active' }}">All<span class="count">{{ $counts->sum() }}</span></a>
                    <a href="{{ route('admin.blocks.index', array_filter(['type' => 'ip', 'q' => $search])) }}" class="{{ $type === 'ip' ? 'active' : '' }}">IP<span class="count">{{ $counts['ip'] ?? 0 }}</span></a>
                    <a href="{{ route('admin.blocks.index', array_filter(['type' => 'device', 'q' => $search])) }}" class="{{ $type === 'device' ? 'active' : '' }}">Device<span class="count">{{ $counts['device'] ?? 0 }}</span></a>
                </nav>
                <form method="GET" class="ms-auto d-flex gap-2" role="search">
                    @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
                    <label class="visually-hidden" for="block-search">Search blocks</label>
                    <input type="search" id="block-search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="IP, device or reason">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Blocked</th><th>Reason</th><th>Since</th><th class="w-1"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @forelse($entries as $entry)
                            <tr>
                                <td>
                                    <span class="badge {{ $entry->type === 'ip' ? 'bg-red-lt' : 'bg-orange-lt' }} me-1">{{ $entry->type === 'ip' ? 'IP' : 'Device' }}</span>
                                    <span class="font-monospace small text-break-all">{{ $entry->value }}</span>
                                </td>
                                <td class="small text-break-all">{{ $entry->reason }}</td>
                                <td class="small text-secondary text-nowrap">{{ $entry->created_at->format('d M Y, h:i A') }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.blocks.destroy', $entry) }}" data-confirm="Let {{ $entry->value }} check out again?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Unblock</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty-state">@include('admin.partials.icon', ['name' => 'ban', 'size' => 40])<div>Nobody is blocked.</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($entries->hasPages())
                <div class="card-footer">{{ $entries->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
