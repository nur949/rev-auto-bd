<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\BlockedEntry;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    private const PER_PAGE = [20, 50, 100];

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));
        $perPage = in_array($request->integer('per_page'), self::PER_PAGE, true) ? $request->integer('per_page') : self::PER_PAGE[0];
        $canSeeTeam = ! $user->isScopedCallAgent();

        // Pending opens on the unassigned queue; ?agent=<id> shows one agent's queue and ?agent=all every pending order.
        $agent = (string) $request->query('agent');
        $blockedOnly = $request->query('blocked') === 'only';
        $blocked = $status === OrderStatus::Cancelled && $canSeeTeam ? BlockedEntry::values() : null;
        $like = '%'.addcslashes($search, '%_\\').'%';

        $orders = Order::visibleTo($user)
            ->with(['items.product:id,image', 'agent:id,name', 'comments'])
            ->withCount('comments')
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($status === OrderStatus::Pending && $canSeeTeam && $agent !== 'all', function (Builder $query) use ($agent) {
                ctype_digit($agent) ? $query->where('assigned_to', (int) $agent) : $query->whereNull('assigned_to');
            })
            ->when($blocked, fn (Builder $query) => $blockedOnly
                ? $query->blockedBy($blocked)
                : $query->whereNot(fn (Builder $q) => $q->blockedBy($blocked)))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('order_number', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('customer_name', 'like', $like)))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $counts = Order::visibleTo($user)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE,
            'counts' => $counts,
            'agent' => $agent,
            'blockedOnly' => $blockedOnly,
            'pendingQueues' => $status === OrderStatus::Pending && $canSeeTeam ? $this->pendingQueues() : null,
            'cancelledSplit' => $blocked ? [
                'blocked' => Order::where('status', OrderStatus::Cancelled)->blockedBy($blocked)->count(),
                'total' => (int) ($counts[OrderStatus::Cancelled->value] ?? 0),
            ] : null,
            'agents' => $user->hasPerm('callcenter-assign') ? self::agents() : collect(),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->ensureVisible($request->user(), $order);

        $order->load('items.product:id,slug,image,stock', 'customer', 'agent:id,name', 'comments');

        $history = $order->customer_id
            ? Order::where('customer_id', $order->customer_id)->whereKeyNot($order->id)->latest()->limit(5)->get(['id', 'order_number', 'status', 'total', 'created_at'])
            : collect();

        return view('admin.orders.show', [
            'order' => $order,
            'history' => $history,
            'isBlocked' => BlockedEntry::isBlocked($order->ip, $order->device_id),
        ]);
    }

    public function updateStatus(Request $request, Order $order, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        $this->authorizeStatusChange($request->user());
        $this->ensureVisible($request->user(), $order);

        $validated = $request->validate(['status' => ['required', Rule::enum(OrderStatus::class)]]);
        $status = OrderStatus::from($validated['status']);

        $changeStatus->handle($order, $status);

        return back()->with('success', "Order {$order->order_number} is now {$status->label()}.");
    }

    public function bulkStatus(Request $request, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        $this->authorizeStatusChange($request->user());

        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
        ]);
        $status = OrderStatus::from($validated['status']);

        $orders = Order::visibleTo($request->user())->whereIn('id', $validated['ids'])->get();
        $orders->each(fn (Order $order) => $changeStatus->handle($order, $status));

        return back()->with('success', $orders->count().' '.Str::plural('order', $orders->count())." set to {$status->label()}.");
    }

    public function bulkAssign(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPerm('callcenter-assign'), 403, 'Your role cannot assign orders.');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'agent' => ['nullable', 'string', 'max:20'],
        ]);

        $ids = array_values(array_unique($validated['ids']));
        $pick = (string) ($validated['agent'] ?? '');

        if ($pick === '') {
            $count = Order::whereIn('id', $ids)->update(['assigned_to' => null, 'assigned_at' => null]);

            return back()->with('success', $count.' '.Str::plural('order', $count).' unassigned.');
        }

        $pool = self::agents()->pluck('id');
        $pool = $pick === 'random' ? $pool->shuffle()->values() : $pool->filter(fn (int $id) => $id === (int) $pick)->values();

        if ($pool->isEmpty()) {
            return back()->with('error', $pick === 'random' ? 'There are no call center agents yet.' : 'That person cannot take orders.');
        }

        foreach ($ids as $index => $id) {
            Order::whereKey($id)->update(['assigned_to' => $pool[$index % $pool->count()], 'assigned_at' => now()]);
        }

        return back()->with('success', count($ids).' '.Str::plural('order', count($ids)).' assigned.');
    }

    public function invoice(Request $request, Order $order): View
    {
        abort_unless($request->user()->hasPerm('orders-invoice-print'), 403, 'Your role cannot print invoices.');
        $this->ensureVisible($request->user(), $order);

        return view('admin.orders.invoice', ['order' => $order->load('items')]);
    }

    public function destroy(Request $request, Order $order, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        abort_unless($request->user()->hasPerm('orders-delete'), 403, 'Your role cannot delete orders.');
        $this->ensureVisible($request->user(), $order);

        // A deleted order would keep its stock reserved for good, so it is released first.
        $changeStatus->handle($order, OrderStatus::Cancelled);
        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', "Order {$order->order_number} deleted.");
    }

    /**
     * Staff who can be handed orders: everyone whose role opens orders or the call center.
     *
     * @return Collection<int, User>
     */
    public static function agents(): Collection
    {
        return User::with('role.permissions')
            ->whereNotNull('role_id')
            ->where('is_admin', false)
            ->orderBy('name')
            ->get(['id', 'name', 'role_id'])
            ->filter(fn (User $agent) => $agent->canSection('callcenter') || $agent->canSection('orders'))
            ->values();
    }

    private function authorizeStatusChange(User $user): void
    {
        abort_unless($user->hasPerm('orders-status-change'), 403, 'Your role cannot change order status.');
    }

    private function ensureVisible(User $user, Order $order): void
    {
        abort_unless($order->isVisibleTo($user), 403, 'This order is not assigned to you.');
    }

    /**
     * @return array{unassigned: int, all: int, agents: Collection<int, array{id: int, name: string, count: int}>}
     */
    private function pendingQueues(): array
    {
        $rows = Order::where('status', OrderStatus::Pending)
            ->selectRaw('assigned_to, COUNT(*) as c')
            ->groupBy('assigned_to')
            ->get();

        $assigned = $rows->whereNotNull('assigned_to');
        $names = User::whereIn('id', $assigned->pluck('assigned_to'))->pluck('name', 'id');

        return [
            'unassigned' => (int) $rows->whereNull('assigned_to')->sum('c'),
            'all' => (int) $rows->sum('c'),
            'agents' => $assigned
                ->map(fn ($row) => ['id' => $row->assigned_to, 'name' => $names[$row->assigned_to] ?? 'Removed user', 'count' => (int) $row->c])
                ->sortByDesc('count')
                ->values(),
        ];
    }
}
