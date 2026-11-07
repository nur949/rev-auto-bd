<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ConvertIncompleteOrder;
use App\Http\Controllers\Controller;
use App\Models\IncompleteOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IncompleteOrderController extends Controller
{
    private const FILTERS = ['all', 'phone', 'nophone'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'all';
        $like = '%'.addcslashes($search, '%_\\').'%';

        $rows = IncompleteOrder::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('address', 'like', $like)
                ->orWhere('ip', 'like', $like)))
            ->when($filter === 'phone', fn ($query) => $query->whereNotNull('phone')->where('phone', '!=', ''))
            ->when($filter === 'nophone', fn ($query) => $query->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', '')))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        $stats = IncompleteOrder::selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN phone IS NOT NULL AND phone != '' THEN 1 ELSE 0 END) as reachable, SUM(cart_total) as value, MAX(updated_at) as latest"
        )->first();

        return view('admin.incomplete.index', [
            'rows' => $rows,
            'search' => $search,
            'filter' => $filter,
            'stats' => $stats,
            'agents' => $request->user()->hasPerm('callcenter-assign') ? OrderController::agents() : collect(),
        ]);
    }

    public function convert(IncompleteOrder $incomplete, ConvertIncompleteOrder $convert): RedirectResponse
    {
        $order = $convert->handle($incomplete);

        if (! $order) {
            return back()->with('error', 'This cart cannot become an order: it needs a valid phone number and at least one product that is in stock.');
        }

        return redirect()->route('admin.orders.show', $order)->with('success', "Order {$order->order_number} created from the abandoned checkout. Call the customer to confirm.");
    }

    public function bulkConvert(Request $request, ConvertIncompleteOrder $convert): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
            'agent' => ['nullable', 'string', 'max:20'],
        ]);

        $pick = (string) ($validated['agent'] ?? '');
        $pool = collect();

        if ($pick !== '' && $request->user()->hasPerm('callcenter-assign')) {
            $pool = OrderController::agents()->pluck('id');
            $pool = $pick === 'random' ? $pool->shuffle()->values() : $pool->filter(fn (int $id) => $id === (int) $pick)->values();
        }

        $created = 0;
        $skipped = 0;

        foreach (IncompleteOrder::whereIn('id', $validated['ids'])->get() as $index => $incomplete) {
            $agentId = $pool->isNotEmpty() ? $pool[$index % $pool->count()] : null;
            $convert->handle($incomplete, $agentId) ? $created++ : $skipped++;
        }

        $message = $created.' '.Str::plural('order', $created).' created';
        $message .= $skipped ? ", {$skipped} skipped (no valid phone or nothing in stock)." : '.';

        return back()->with($created ? 'success' : 'error', $message);
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);

        $count = IncompleteOrder::whereIn('id', $validated['ids'])->delete();

        return back()->with('success', $count.' abandoned '.Str::plural('checkout', $count).' removed.');
    }

    public function destroy(IncompleteOrder $incomplete): RedirectResponse
    {
        $incomplete->delete();

        return back()->with('success', 'Abandoned checkout removed.');
    }
}
