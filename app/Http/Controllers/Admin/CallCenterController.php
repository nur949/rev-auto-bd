<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CallCenterController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($validated['from'] ?? today()->subDays(29))->startOfDay();
        $to = Carbon::parse($validated['to'] ?? today())->endOfDay();

        $viewer = $request->user();
        $canAssign = $viewer->hasPerm('callcenter-assign');

        // Agents without assign rights come here to see their own numbers, not the team's.
        $agents = $canAssign ? OrderController::agents() : collect([$viewer]);

        $counts = Order::whereIn('assigned_to', $agents->pluck('id'))
            ->whereBetween('assigned_at', [$from, $to])
            ->selectRaw('assigned_to, status, COUNT(*) as c')
            ->groupBy('assigned_to', 'status')
            ->get()
            ->groupBy('assigned_to');

        $approved = array_map(fn (OrderStatus $status) => $status->value, OrderStatus::approved());

        $summary = $agents->map(function (User $agent) use ($counts, $approved) {
            $byStatus = ($counts[$agent->id] ?? collect())->pluck('c', 'status')->map(fn ($c) => (int) $c);
            $total = $byStatus->sum();
            $done = $byStatus->only($approved)->sum();

            return [
                'id' => $agent->id,
                'name' => $agent->name,
                'statuses' => $byStatus,
                'approved' => $done,
                'total' => $total,
                'efficiency' => $total > 0 ? (int) round($done / $total * 100) : 0,
            ];
        })->sortByDesc('approved')->values();

        $queue = Order::whereIn('status', [OrderStatus::Pending, OrderStatus::Hold])
            ->when(! $canAssign, fn ($query) => $query->where('assigned_to', $viewer->id))
            ->selectRaw('status, assigned_to IS NULL as unassigned, COUNT(*) as c')
            ->groupBy('status', 'unassigned')
            ->get();

        $count = fn (OrderStatus $status, bool $unassigned) => (int) $queue
            ->where('status', $status)
            ->filter(fn ($row) => (bool) $row->unassigned === $unassigned)
            ->sum('c');

        return view('admin.call-center.index', [
            'from' => $from,
            'to' => $to,
            'canAssign' => $canAssign,
            'agents' => $agents,
            'summary' => $summary,
            'stats' => [
                'pending_unassigned' => $count(OrderStatus::Pending, true),
                'pending_assigned' => $count(OrderStatus::Pending, false),
                'hold_unassigned' => $count(OrderStatus::Hold, true),
                'hold_assigned' => $count(OrderStatus::Hold, false),
            ],
            'unassigned' => $canAssign
                ? Order::whereNull('assigned_to')->where('status', OrderStatus::Pending)->latest()->limit(20)->get(['id', 'order_number', 'customer_name', 'phone', 'total', 'created_at'])
                : collect(),
        ]);
    }

    /**
     * Hand a number of unassigned pending orders to the chosen agents, picked at random and dealt round robin.
     */
    public function assign(Request $request): RedirectResponse
    {
        $this->authorizeAssign($request->user());

        $validated = $request->validate([
            'agent_ids' => ['required', 'array', 'min:1'],
            'agent_ids.*' => ['integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $agentIds = OrderController::agents()->pluck('id')->intersect($validated['agent_ids'])->shuffle()->values();

        if ($agentIds->isEmpty()) {
            return back()->with('error', 'Pick at least one agent who can take orders.');
        }

        $orderIds = Order::whereNull('assigned_to')
            ->where('status', OrderStatus::Pending)
            ->inRandomOrder()
            ->limit($validated['quantity'])
            ->pluck('id');

        if ($orderIds->isEmpty()) {
            return back()->with('error', 'There are no unassigned pending orders right now.');
        }

        foreach ($orderIds as $index => $orderId) {
            // The whereNull guard keeps an order that someone else assigned a moment ago with its agent.
            Order::whereKey($orderId)->whereNull('assigned_to')->update([
                'assigned_to' => $agentIds[$index % $agentIds->count()],
                'assigned_at' => now(),
            ]);
        }

        return back()->with('success', $orderIds->count().' '.Str::plural('order', $orderIds->count()).' shared between '.$agentIds->count().' '.Str::plural('agent', $agentIds->count()).'.');
    }

    public function unassign(Request $request): RedirectResponse
    {
        $this->authorizeAssign($request->user());

        $validated = $request->validate([
            'agent_id' => ['nullable', 'integer', 'exists:users,id'],
            'only_pending' => ['nullable', 'boolean'],
        ]);

        $count = Order::whereNotNull('assigned_to')
            ->when($validated['agent_id'] ?? null, fn ($query, $id) => $query->where('assigned_to', $id))
            ->when($request->boolean('only_pending'), fn ($query) => $query->where('status', OrderStatus::Pending))
            ->update(['assigned_to' => null, 'assigned_at' => null]);

        return back()->with('success', $count.' '.Str::plural('order', $count).' taken back into the shared queue.');
    }

    private function authorizeAssign(User $user): void
    {
        abort_unless($user->hasPerm('callcenter-assign'), 403, 'Your role cannot assign orders.');
    }
}
