<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedEntry;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlockController extends Controller
{
    private const TYPES = [BlockedEntry::TYPE_IP, BlockedEntry::TYPE_DEVICE];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $type = in_array($request->query('type'), self::TYPES, true) ? $request->query('type') : null;
        $like = '%'.addcslashes($search, '%_\\').'%';

        $entries = BlockedEntry::query()
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('value', 'like', $like)->orWhere('reason', 'like', $like)))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.blocks.index', [
            'entries' => $entries,
            'search' => $search,
            'type' => $type,
            'counts' => BlockedEntry::selectRaw('type, COUNT(*) as c')->groupBy('type')->pluck('c', 'type'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(self::TYPES)],
            'value' => ['required', 'string', 'max:64', $request->input('type') === BlockedEntry::TYPE_IP ? 'ip' : 'alpha_dash'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        BlockedEntry::updateOrCreate(
            ['type' => $validated['type'], 'value' => trim($validated['value'])],
            ['reason' => $validated['reason'] ?: 'Blocked by '.$request->user()->name],
        );

        return back()->with('success', ($validated['type'] === BlockedEntry::TYPE_IP ? 'IP ' : 'Device ').$validated['value'].' can no longer check out.');
    }

    public function destroy(BlockedEntry $block): RedirectResponse
    {
        $block->delete();

        return back()->with('success', "{$block->value} can check out again.");
    }

    /**
     * Block the IP or device behind a set of selected orders in one go.
     */
    public function bulkBlock(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canSection('settings'), 403, 'Your role cannot block IPs or devices.');

        $validated = $request->validate([
            'type' => ['required', Rule::in(self::TYPES)],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);

        $column = $validated['type'] === BlockedEntry::TYPE_IP ? 'ip' : 'device_id';

        $values = Order::whereIn('id', $validated['ids'])
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->pluck($column);

        if ($values->isEmpty()) {
            return back()->with('error', 'None of the selected orders has a recorded '.($column === 'ip' ? 'IP' : 'device').'.');
        }

        $reason = 'Blocked from the order list by '.$request->user()->name;

        foreach ($values as $value) {
            BlockedEntry::firstOrCreate(['type' => $validated['type'], 'value' => $value], ['reason' => $reason]);
        }

        $label = $column === 'ip' ? 'IP' : 'device';

        return back()->with('success', $values->count().' '.Str::plural($label, $values->count()).' blocked.');
    }
}
