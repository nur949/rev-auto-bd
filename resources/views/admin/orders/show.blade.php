@extends('admin.layout')

@php
    use App\Enums\OrderStatus;
    use App\Enums\ShippingZone;
    use App\Http\Controllers\Admin\CourierController;
    use App\Http\Controllers\Admin\OrderController;
    use App\Models\Customer;
    use App\Support\Money;

    $user = auth()->user();
    $zone = ShippingZone::tryFrom((string) $order->shipping_zone);
    $canBook = $user->hasPerm('orders-status-change')
        && ! $order->consignment_id
        && ! in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned, OrderStatus::Delivered], true);
    $couriers = $canBook ? CourierController::available() : [];
    $trackingUrl = $order->consignment_id ? CourierController::trackingUrl($order) : null;
@endphp

@section('title', 'Order '.$order->order_number)

@section('breadcrumb')
    <a href="{{ route('admin.orders.index') }}" class="text-reset">Orders</a>
    <span aria-hidden="true">/</span>
    <span>{{ $order->order_number }}</span>
@endsection

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <h1 class="page-title">
                Order {{ $order->order_number }}
                <span class="badge bg-{{ $order->status->color() }}-lt ms-2">{{ $order->status->label() }}</span>
            </h1>
            <div class="text-secondary mt-1">Placed {{ $order->created_at->format('d M Y, h:i A') }}, cash on delivery</div>
        </div>
        <div class="col-12 col-md-auto">
            <div class="btn-list">
                <a href="tel:{{ $order->phone }}" class="btn btn-outline-secondary">
                    @include('admin.partials.icon', ['name' => 'phone', 'size' => 16])<span class="ms-1">Call</span>
                </a>
                <button type="button" class="btn btn-outline-secondary" data-fraud-url="{{ route('admin.orders.fraud-check', ['phone' => $order->phone]) }}" data-fraud-phone="{{ $order->phone }}">
                    @include('admin.partials.icon', ['name' => 'shield', 'size' => 16])<span class="ms-1">Fraud check</span>
                </button>
                @if($user->hasPerm('orders-invoice-print'))
                    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                        @include('admin.partials.icon', ['name' => 'printer', 'size' => 16])<span class="ms-1">Invoice</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">Items</h2></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr><th>Product</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if($image = $item->product_image ?: $item->product?->image)
                                            <img src="{{ asset($image) }}" alt="" class="table-img">
                                        @endif
                                        <div>
                                            @if($item->product)
                                                <a href="{{ url('/product/'.$item->product->slug) }}" target="_blank" rel="noopener">{{ $item->product_name }}</a>
                                                <div class="small text-secondary">{{ $item->product->stock }} in stock now</div>
                                            @else
                                                {{ $item->product_name }}
                                                <div class="small text-secondary">Product removed from the catalog</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="num">{{ Money::bdt($item->price) }}</td>
                                <td class="num">{{ $item->quantity }}</td>
                                <td class="num">{{ Money::bdt($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="num text-secondary">Subtotal</td><td class="num">{{ Money::bdt($order->subtotal) }}</td></tr>
                        <tr><td colspan="3" class="num text-secondary">Delivery{{ $zone ? ', '.$zone->label() : '' }}</td><td class="num">{{ Money::bdt($order->shipping_cost) }}</td></tr>
                        @if($order->discount > 0)
                            <tr><td colspan="3" class="num text-secondary">Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</td><td class="num text-success">-{{ Money::bdt($order->discount) }}</td></tr>
                        @endif
                        <tr class="fw-bold"><td colspan="3" class="num">Collect from customer</td><td class="num">{{ Money::bdt($order->total) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Notes from the team</h2>
                <div class="card-actions">
                    <button type="button" class="btn btn-sm btn-primary" data-comments-url="{{ route('admin.orders.comments.index', $order) }}" data-comments-title="{{ $order->order_number }}">Add note</button>
                </div>
            </div>
            <div class="card-body">
                @forelse($order->comments as $comment)
                    <div class="border-start border-2 ps-3 py-1 {{ $loop->last ? '' : 'mb-3' }}">
                        <div class="small"><strong>{{ $comment->author_name }}</strong> <span class="text-secondary">{{ $comment->created_at->format('d M Y, h:i A') }}</span></div>
                        <div class="text-break-all">{{ $comment->body }}</div>
                    </div>
                @empty
                    <div class="text-secondary">No notes yet. Log every call so the next person knows where things stand.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if($user->hasPerm('orders-status-change'))
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Status</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                        @csrf
                        <label class="form-label" for="status">Move this order to</label>
                        <div class="d-flex gap-2">
                            <select id="status" name="status" class="form-select">
                                @foreach(OrderStatus::cases() as $case)
                                    <option value="{{ $case->value }}" @selected($order->status === $case)>{{ $case->label() }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary">Save</button>
                        </div>
                        <div class="form-hint">Cancelled and returned put the stock back.</div>
                    </form>
                </div>
            </div>
        @endif

        @if($order->consignment_id || $couriers !== [])
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Courier</h2></div>
                <div class="card-body">
                    @if($order->consignment_id)
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-secondary fw-normal">Courier</dt>
                            <dd class="col-7">{{ ucfirst((string) $order->courier_name) }}</dd>
                            <dt class="col-5 text-secondary fw-normal">Consignment</dt>
                            <dd class="col-7 text-break-all">{{ $order->consignment_id }}</dd>
                            <dt class="col-5 text-secondary fw-normal">Tracking code</dt>
                            <dd class="col-7 text-break-all">{{ $order->tracking_code ?? 'None' }}</dd>
                            @if($order->courier_status)
                                <dt class="col-5 text-secondary fw-normal">Courier status</dt>
                                <dd class="col-7">{{ Str::headline($order->courier_status) }}</dd>
                            @endif
                        </dl>
                        @if($trackingUrl)
                            <a href="{{ $trackingUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary mt-3">
                                @include('admin.partials.icon', ['name' => 'external', 'size' => 16])<span class="ms-1">Open tracking page</span>
                            </a>
                        @endif
                    @else
                        <form method="POST" action="{{ route('admin.orders.send-courier') }}" data-confirm="Book order {{ $order->order_number }} with the selected courier? It moves to Shipped.">
                            @csrf
                            <input type="hidden" name="ids[]" value="{{ $order->id }}">
                            <label class="form-label" for="courier">Send this order to</label>
                            <div class="d-flex gap-2">
                                <select id="courier" name="courier" class="form-select" required>
                                    @foreach($couriers as $slug => $courier)
                                        <option value="{{ $slug }}">{{ $courier->label() }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary">Send</button>
                            </div>
                            <div class="form-hint">Collects {{ Money::bdt($order->total) }} on delivery. Run a fraud check first if unsure.</div>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        @if($user->hasPerm('callcenter-assign'))
            @php $agents = OrderController::agents(); @endphp
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Agent</h2></div>
                <div class="card-body">
                    @if($order->agent)
                        <div class="mb-2">{{ $order->agent->name }} <span class="text-secondary small">since {{ $order->assigned_at?->format('d M, h:i A') }}</span></div>
                    @endif
                    <form method="POST" action="{{ route('admin.orders.bulk-assign') }}" class="d-flex gap-2">
                        @csrf
                        <input type="hidden" name="ids[]" value="{{ $order->id }}">
                        <label class="visually-hidden" for="agent">Agent</label>
                        <select id="agent" name="agent" class="form-select">
                            <option value="">Nobody</option>
                            @foreach($agents as $agentOption)
                                <option value="{{ $agentOption->id }}" @selected($order->assigned_to === $agentOption->id)>{{ $agentOption->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-secondary">Assign</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-header">
                <h2 class="card-title">Customer</h2>
                @if($order->customer && $user->canSection('customers'))
                    <div class="card-actions"><a href="{{ route('admin.customers.show', $order->customer) }}">Profile</a></div>
                @endif
            </div>
            <div class="card-body">
                <div class="fw-semibold">{{ $order->customer_name }}</div>
                <div class="d-flex flex-wrap gap-3 my-1">
                    <a href="tel:{{ $order->phone }}">{{ $order->phone }}</a>
                    <a href="https://wa.me/88{{ Customer::normalizePhone($order->phone) }}" target="_blank" rel="noopener" class="text-success">WhatsApp</a>
                </div>
                @if($order->email)<div class="text-break-all small">{{ $order->email }}</div>@endif
                <div class="text-secondary mt-2 text-break-all">{{ $order->address }}</div>
                <div class="text-secondary">{{ $order->city }}</div>
                @if($order->note)
                    <div class="order-note mt-3 text-break-all"><strong>Customer note:</strong> {{ $order->note }}</div>
                @endif
                @if($order->customer?->isBlocked())
                    <div class="alert alert-danger mt-3 mb-0 py-2">This customer is blocked.</div>
                @endif
            </div>
            @if($history->isNotEmpty())
                <div class="card-body border-top">
                    <div class="small text-secondary mb-2">Earlier orders</div>
                    @foreach($history as $past)
                        <div class="d-flex justify-content-between small mb-1">
                            <a href="{{ route('admin.orders.show', $past) }}">{{ $past->order_number }}</a>
                            <span><span class="badge bg-{{ $past->status->color() }}-lt">{{ $past->status->label() }}</span> {{ Money::bdt($past->total) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Where it came from</h2></div>
            <div class="card-body small">
                <div class="mb-1"><span class="text-secondary">IP</span> {{ $order->ip ?? 'Not recorded' }}</div>
                <div class="mb-2 text-break-all"><span class="text-secondary">Device</span> {{ $order->device_id ?? 'Not recorded' }}</div>
                @if($isBlocked)
                    <div class="alert alert-danger py-2 mb-0">This IP or device is blocked from checkout.</div>
                @elseif($user->canSection('settings') && ($order->ip || $order->device_id))
                    <div class="btn-list">
                        @foreach(['ip' => $order->ip, 'device' => $order->device_id] as $type => $value)
                            @continue(! $value)
                            <form method="POST" action="{{ route('admin.blocks.store') }}" data-confirm="{{ $type === 'ip' ? 'Block IP '.$value.'? Everyone on this network loses checkout.' : 'Block this device? Other devices on the same network keep access.' }}">
                                @csrf
                                <input type="hidden" name="type" value="{{ $type }}">
                                <input type="hidden" name="value" value="{{ $value }}">
                                <input type="hidden" name="reason" value="Blocked from order {{ $order->order_number }}">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Block {{ $type === 'ip' ? 'IP' : 'device' }}</button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@include('admin.orders.partials.comment-modal')
@include('admin.orders.partials.fraud-modal')
@endsection
