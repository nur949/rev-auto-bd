@extends('admin.layout')

@php
    use App\Enums\OrderStatus;
    use App\Support\Money;

    $columns = [OrderStatus::Pending, OrderStatus::Hold, OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned];
@endphp

@section('title', 'Call center')

@section('content')
<div class="page-header mb-3">
    <div class="row g-2 align-items-end">
        <div class="col">
            <h1 class="page-title">Call center</h1>
            <div class="text-secondary mt-1">{{ $canAssign ? 'Share new orders between agents and see how each of them is doing.' : 'Your assigned orders and how they ended up.' }}</div>
        </div>
        <div class="col-12 col-md-auto">
            <form method="GET" class="d-flex flex-wrap align-items-end gap-2">
                <div>
                    <label class="form-label small mb-1" for="from">From</label>
                    <input type="date" id="from" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label small mb-1" for="to">To</label>
                    <input type="date" id="to" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm">
                </div>
                <button type="submit" class="btn btn-sm btn-outline-secondary">Show</button>
            </form>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="row g-0">
        @php
            $tiles = $canAssign
                ? [['Pending, nobody on it', $stats['pending_unassigned'], ['status' => 'pending']], ['Pending, with an agent', $stats['pending_assigned'], ['status' => 'pending', 'agent' => 'all']], ['On hold, nobody on it', $stats['hold_unassigned'], ['status' => 'hold']], ['On hold, with an agent', $stats['hold_assigned'], ['status' => 'hold']]]
                : [['Your pending orders', $stats['pending_assigned'], ['status' => 'pending']], ['Your orders on hold', $stats['hold_assigned'], ['status' => 'hold']]];
        @endphp
        @foreach($tiles as [$label, $value, $query])
            <div class="col-6 col-lg p-3 {{ $loop->last ? '' : 'border-end' }} {{ $loop->index < 2 && count($tiles) > 2 ? 'border-bottom border-lg-bottom-0' : '' }}">
                <a href="{{ route('admin.orders.index', $query) }}" class="stat-link">
                    <div class="stat-label">{{ $label }}</div>
                    <div class="stat-value">{{ number_format($value) }}</div>
                </a>
            </div>
        @endforeach
    </div>
</div>

<div class="row row-cards">
    <div class="{{ $canAssign ? 'col-xl-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Results, {{ $from->format('d M') }} to {{ $to->format('d M Y') }}</h2>
                <div class="card-actions small text-secondary">By the date an order was assigned</div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Agent</th>
                            @foreach($columns as $column)
                                <th class="num">{{ $column->label() }}</th>
                            @endforeach
                            <th class="num">Total</th>
                            <th class="num">Confirmed rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summary as $row)
                            <tr>
                                <td class="fw-semibold text-nowrap">{{ $row['name'] }}</td>
                                @foreach($columns as $column)
                                    <td class="num {{ ($row['statuses'][$column->value] ?? 0) ? '' : 'text-secondary' }}">{{ $row['statuses'][$column->value] ?? 0 }}</td>
                                @endforeach
                                <td class="num fw-semibold">{{ $row['total'] }}</td>
                                <td class="num">
                                    <span class="{{ $row['efficiency'] >= 70 ? 'text-success' : ($row['efficiency'] >= 40 ? 'text-warning' : 'text-danger') }} fw-semibold">{{ $row['efficiency'] }}%</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($columns) + 3 }}"><div class="empty-state">No agents yet. Give a staff member the "Call center agent" role under Staff.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-secondary">Confirmed rate counts confirmed, processing, shipped and delivered orders out of everything the agent was given.</div>
        </div>
    </div>

    @if($canAssign)
        <div class="col-xl-4">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Share pending orders</h2></div>
                <div class="card-body">
                    @if($agents->isEmpty())
                        <div class="text-secondary">Add a staff member with the call center or orders section first.</div>
                    @else
                        <form method="POST" action="{{ route('admin.call-center.assign') }}">
                            @csrf
                            <fieldset class="mb-3">
                                <legend class="form-label">Agents</legend>
                                @foreach($agents as $agentOption)
                                    <label class="form-check">
                                        <input type="checkbox" class="form-check-input" name="agent_ids[]" value="{{ $agentOption->id }}" @checked(in_array($agentOption->id, old('agent_ids', [])))>
                                        <span class="form-check-label">{{ $agentOption->name }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                            <div class="mb-3">
                                <label class="form-label" for="quantity">How many orders</label>
                                <input type="number" id="quantity" name="quantity" value="{{ old('quantity', min(50, max(1, $stats['pending_unassigned']))) }}" min="1" max="500" class="form-control" required>
                                <div class="form-hint">{{ $stats['pending_unassigned'] }} unassigned pending orders right now. They are picked at random and dealt out evenly.</div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100" @disabled($stats['pending_unassigned'] === 0)>Share orders</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title">Take orders back</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.call-center.unassign') }}" data-confirm="Take these orders back into the shared queue?">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="unassign-agent">From</label>
                            <select id="unassign-agent" name="agent_id" class="form-select">
                                <option value="">Every agent</option>
                                @foreach($agents as $agentOption)
                                    <option value="{{ $agentOption->id }}">{{ $agentOption->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="hidden" name="only_pending" value="0">
                        <label class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" name="only_pending" value="1" checked>
                            <span class="form-check-label">Only orders still pending</span>
                        </label>
                        <button type="submit" class="btn btn-outline-secondary w-100">Take back</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Waiting for an agent</h2></div>
                <div class="list-group list-group-flush">
                    @forelse($unassigned as $order)
                        <a href="{{ route('admin.orders.show', $order) }}" class="list-group-item list-group-item-action py-2">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="fw-semibold">{{ $order->order_number }}</span>
                                <span class="font-monospace small">{{ Money::bdt($order->total) }}</span>
                            </div>
                            <div class="small text-secondary">{{ $order->customer_name }}, {{ $order->phone }}, {{ $order->created_at->diffForHumans() }}</div>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary">Every pending order has an agent.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
