@extends('admin.layout')

@php
    use App\Enums\OrderStatus;
    use App\Http\Controllers\Admin\CourierController;
    use App\Models\Customer;
    use App\Support\Money;

    $user = auth()->user();
    $title = $status ? $status->label().' orders' : 'All orders';
    $keep = array_filter(['q' => $search, 'per_page' => $perPage !== $perPageOptions[0] ? $perPage : null]);
    $canBlock = $user->canSection('settings');
    $canBulk = $user->hasPerm('orders-status-change') || $agents->isNotEmpty() || $canBlock;
    $couriers = $user->hasPerm('orders-status-change') ? CourierController::available() : [];
@endphp

@section('title', $title)

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">{{ $title }} <span class="text-secondary fw-normal ms-1">{{ number_format($orders->total()) }}</span></h1>
        </div>
        <div class="col-12 col-md-auto">
            <form method="GET" class="d-flex gap-2" role="search">
                @if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
                @if($agent !== '')<input type="hidden" name="agent" value="{{ $agent }}">@endif
                <label class="visually-hidden" for="order-search">Search orders</label>
                <input type="search" id="order-search" name="q" value="{{ $search }}" class="form-control" placeholder="Order no, phone or name">
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
        </div>
    </div>
</div>

<nav class="status-tabs" aria-label="Order status">
    <a href="{{ route('admin.orders.index', $keep) }}" class="{{ $status ? '' : 'active' }}">All<span class="count">{{ $counts->sum() }}</span></a>
    @foreach(OrderStatus::cases() as $case)
        <a href="{{ route('admin.orders.index', ['status' => $case->value] + $keep) }}" class="{{ $status === $case ? 'active' : '' }}">
            {{ $case->label() }}<span class="count">{{ $counts[$case->value] ?? 0 }}</span>
        </a>
    @endforeach
</nav>

@if($pendingQueues)
    <div class="row g-2 mb-3">
        @php
            $queues = collect([
                ['', 'Unassigned', $pendingQueues['unassigned']],
                ['all', 'All pending', $pendingQueues['all']],
            ])->concat($pendingQueues['agents']->map(fn ($row) => [(string) $row['id'], $row['name'], $row['count']]));
        @endphp
        @foreach($queues as [$key, $label, $count])
            <div class="col-6 col-md-3 col-xl-2">
                <a href="{{ route('admin.orders.index', array_filter(['status' => 'pending', 'agent' => $key]) + $keep) }}" class="card card-sm stat-link {{ $agent === $key ? 'is-active' : '' }}">
                    <div class="card-body">
                        <div class="stat-label text-truncate" title="{{ $label }}">{{ $label }}</div>
                        <div class="h3 mb-0">{{ $count }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endif

@if($cancelledSplit)
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3 col-xl-2">
            <a href="{{ route('admin.orders.index', ['status' => 'cancelled'] + $keep) }}" class="card card-sm stat-link {{ $blockedOnly ? '' : 'is-active' }}">
                <div class="card-body"><div class="stat-label">Cancelled</div><div class="h3 mb-0">{{ $cancelledSplit['total'] - $cancelledSplit['blocked'] }}</div></div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <a href="{{ route('admin.orders.index', ['status' => 'cancelled', 'blocked' => 'only'] + $keep) }}" class="card card-sm stat-link {{ $blockedOnly ? 'is-active' : '' }}">
                <div class="card-body"><div class="stat-label">From blocked IP or device</div><div class="h3 mb-0">{{ $cancelledSplit['blocked'] }}</div></div>
            </a>
        </div>
    </div>
@endif

@if($canBulk)
    <div class="bulk-bar mb-3">
        <div class="card card-body py-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <strong class="me-2"><span data-selected-count>0</span> selected</strong>
                @if($user->hasPerm('orders-status-change'))
                    <form method="POST" action="{{ route('admin.orders.bulk-status') }}" class="d-flex gap-2" data-bulk data-confirm="Change the status of {count} orders?">
                        @csrf
                        <label class="visually-hidden" for="bulk-status">New status</label>
                        <select id="bulk-status" name="status" class="form-select form-select-sm" required>
                            <option value="">Set status</option>
                            @foreach(OrderStatus::cases() as $case)
                                <option value="{{ $case->value }}">{{ $case->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                    </form>
                @endif
                @foreach($couriers as $slug => $courier)
                    <form method="POST" action="{{ route('admin.orders.send-courier') }}" data-bulk data-confirm="Book {count} orders with {{ $courier->label() }}? Booked, cancelled, returned and delivered orders are skipped.">
                        @csrf
                        <input type="hidden" name="courier" value="{{ $slug }}">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                            @include('admin.partials.icon', ['name' => 'truck', 'size' => 16])<span class="ms-1">Send to {{ $courier->label() }}</span>
                        </button>
                    </form>
                @endforeach
                @if($agents->isNotEmpty())
                    <form method="POST" action="{{ route('admin.orders.bulk-assign') }}" class="d-flex gap-2" data-bulk data-confirm="Update the agent on {count} orders?">
                        @csrf
                        <label class="visually-hidden" for="bulk-agent">Agent</label>
                        <select id="bulk-agent" name="agent" class="form-select form-select-sm">
                            <option value="random">Share between agents</option>
                            @foreach($agents as $agentOption)
                                <option value="{{ $agentOption->id }}">{{ $agentOption->name }}</option>
                            @endforeach
                            <option value="">Remove agent</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Assign</button>
                    </form>
                @endif
                @if($canBlock)
                    @foreach(['ip' => 'Block IP', 'device' => 'Block device'] as $type => $label)
                        <form method="POST" action="{{ route('admin.orders.bulk-block') }}" data-bulk data-confirm="Stop checkout from the {{ $type === 'ip' ? 'IP' : 'device' }} behind {count} orders?">
                            @csrf
                            <input type="hidden" name="type" value="{{ $type }}">
                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ $label }}</button>
                        </form>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    @if($canBulk)
                        <th class="w-1"><input type="checkbox" class="form-check-input m-0" data-check-all aria-label="Select all orders on this page"></th>
                    @endif
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th class="num">Total</th>
                    <th>Status</th>
                    <th class="w-1"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        @if($canBulk)
                            <td><input type="checkbox" class="form-check-input m-0 row-check" value="{{ $order->id }}" aria-label="Select order {{ $order->order_number }}"></td>
                        @endif
                        <td class="text-nowrap">
                            <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                            <div class="order-meta">{{ $order->created_at->format('d M Y') }}</div>
                            <div class="order-meta">{{ $order->created_at->format('h:i A') }}</div>
                        </td>
                        <td style="min-width:220px">
                            <div class="fw-semibold">{{ $order->customer_name }}</div>
                            <div class="order-meta d-flex flex-wrap align-items-center gap-2">
                                <a href="tel:{{ $order->phone }}" class="text-reset">{{ $order->phone }}</a>
                                <a href="https://wa.me/88{{ Customer::normalizePhone($order->phone) }}" target="_blank" rel="noopener" class="text-success" aria-label="WhatsApp {{ $order->customer_name }}">
                                    @include('admin.partials.icon', ['name' => 'whatsapp', 'size' => 16])
                                </a>
                            </div>
                            <div class="order-meta text-break-all">{{ Str::limit($order->address, 70) }}, <strong>{{ $order->city }}</strong></div>
                            @if($order->note)
                                <div class="order-note text-break-all">{{ Str::limit($order->note, 90) }}</div>
                            @endif
                            @foreach($order->comments->take(2) as $comment)
                                <div class="comment-line text-break-all"><strong>{{ $comment->author_name }}</strong> {{ Str::limit($comment->body, 80) }} <time>{{ $comment->created_at->format('d M, h:i A') }}</time></div>
                            @endforeach
                        </td>
                        <td style="min-width:220px">
                            @foreach($order->items as $item)
                                <div class="d-flex align-items-center gap-2 {{ $loop->last ? '' : 'mb-1' }}">
                                    @if($image = $item->product_image ?: $item->product?->image)
                                        <img src="{{ asset($image) }}" alt="" class="table-img" loading="lazy">
                                    @endif
                                    <div class="small">
                                        <div class="text-truncate" style="max-width:220px" title="{{ $item->product_name }}">{{ $item->product_name }}</div>
                                        <div class="text-secondary">{{ $item->quantity }} x {{ Money::bdt($item->price) }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </td>
                        <td class="num">
                            <div class="fw-semibold">{{ Money::bdt($order->total) }}</div>
                            <div class="order-meta">COD</div>
                        </td>
                        <td>
                            <span class="badge bg-{{ $order->status->color() }}-lt">{{ $order->status->label() }}</span>
                            @if($order->agent)
                                <div class="order-meta mt-1 text-nowrap">{{ $order->agent->name }}</div>
                            @endif
                            @if($order->tracking_code)
                                <div class="order-meta mt-1 text-nowrap">{{ ucfirst($order->courier_name) }} {{ $order->tracking_code }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-comments-url="{{ route('admin.orders.comments.index', $order) }}" data-comments-title="{{ $order->order_number }}" data-comments-counter="cc-{{ $order->id }}" aria-label="Comments on {{ $order->order_number }}">
                                    @include('admin.partials.icon', ['name' => 'message', 'size' => 16])
                                    <span class="ms-1" id="cc-{{ $order->id }}">{{ $order->comments_count }}</span>
                                </button>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-label="More actions for {{ $order->order_number }}">More</button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <a class="dropdown-item" href="{{ route('admin.orders.show', $order) }}">Open order</a>
                                        @if($user->hasPerm('orders-invoice-print'))
                                            <a class="dropdown-item" href="{{ route('admin.orders.invoice', $order) }}" target="_blank" rel="noopener">Print invoice</a>
                                        @endif
                                        <a class="dropdown-item" href="tel:{{ $order->phone }}">Call customer</a>
                                        <button type="button" class="dropdown-item" data-fraud-url="{{ route('admin.orders.fraud-check', ['phone' => $order->phone]) }}" data-fraud-phone="{{ $order->phone }}">Fraud check</button>
                                        @if($user->hasPerm('orders-delete'))
                                            <div class="dropdown-divider"></div>
                                            <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Delete order {{ $order->order_number }}? Its stock goes back on the shelf. This cannot be undone.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger">Delete order</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                @include('admin.partials.icon', ['name' => 'inbox', 'size' => 40])
                                <div>{{ $search !== '' ? 'No order matches "'.$search.'".' : 'No orders here yet.' }}</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->total() > $perPageOptions[0])
        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 small text-secondary">
                <label for="per-page">Show</label>
                <select id="per-page" class="form-select form-select-sm w-auto" data-navigate>
                    @foreach($perPageOptions as $option)
                        <option value="{{ request()->fullUrlWithQuery(['per_page' => $option, 'page' => null]) }}" @selected($perPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <span>{{ $orders->firstItem() }} to {{ $orders->lastItem() }} of {{ number_format($orders->total()) }}</span>
            </div>
            {{ $orders->onEachSide(1)->links() }}
        </div>
    @endif
</div>

@include('admin.orders.partials.comment-modal')
@include('admin.orders.partials.fraud-modal')
@endsection
