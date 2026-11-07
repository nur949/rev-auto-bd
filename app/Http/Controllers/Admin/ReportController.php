<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const MAX_DAYS = 366;

    public function __invoke(Request $request): View
    {
        $input = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $to = isset($input['to']) ? CarbonImmutable::parse($input['to'])->endOfDay() : CarbonImmutable::now()->endOfDay();
        $from = isset($input['from']) ? CarbonImmutable::parse($input['from'])->startOfDay() : $to->subDays(29)->startOfDay();

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['from' => 'The start date must be before the end date.']);
        }

        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            throw ValidationException::withMessages(['from' => 'Pick a range of '.self::MAX_DAYS.' days or less.']);
        }

        $cancelled = OrderStatus::Cancelled->value;
        $delivered = OrderStatus::Delivered->value;
        $range = [$from, $to];

        $summary = Order::whereBetween('created_at', $range)
            ->toBase()
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('COALESCE(SUM(CASE WHEN status <> ? THEN total ELSE 0 END), 0) as sales', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status <> ? THEN 1 ELSE 0 END), 0) as sale_orders', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as delivered', [$delivered])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as cancelled', [$cancelled])
            ->first();

        $daily = Order::whereBetween('created_at', $range)
            ->toBase()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders')
            ->selectRaw('COALESCE(SUM(CASE WHEN status <> ? THEN total ELSE 0 END), 0) as sales', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as delivered', [$delivered])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as cancelled', [$cancelled])
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy('day');

        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', $range)
            ->where('orders.status', '<>', $cancelled)
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->select('order_items.product_name')
            ->selectRaw('SUM(order_items.quantity) as quantity, SUM(order_items.total) as sales')
            ->orderByDesc('quantity')
            ->limit(10)
            ->get();

        $districts = Order::whereBetween('created_at', $range)
            ->where('status', '<>', $cancelled)
            ->toBase()
            ->select('city')
            ->selectRaw('COUNT(*) as orders, SUM(total) as sales')
            ->groupBy('city')
            ->orderByDesc('sales')
            ->get();

        $saleOrders = (int) $summary->sale_orders;

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'summary' => [
                'orders' => (int) $summary->orders,
                'sales' => (int) $summary->sales,
                'delivered' => (int) $summary->delivered,
                'cancelled' => (int) $summary->cancelled,
                'average' => $saleOrders > 0 ? intdiv((int) $summary->sales, $saleOrders) : 0,
            ],
            'daily' => $this->fillDays($from, $to, $daily),
            'topProducts' => $topProducts,
            'districts' => $districts,
        ]);
    }

    /**
     * Every day in the range, newest first, so quiet days show as zero instead of disappearing.
     *
     * @param  Collection<string, object>  $rows
     * @return Collection<int, array{day: CarbonImmutable, orders: int, sales: int, delivered: int, cancelled: int}>
     */
    private function fillDays(CarbonImmutable $from, CarbonImmutable $to, Collection $rows): Collection
    {
        return collect(CarbonPeriod::create($from->startOfDay(), $to->startOfDay()))
            ->map(function ($day) use ($rows) {
                $row = $rows->get($day->format('Y-m-d'));

                return [
                    'day' => CarbonImmutable::instance($day),
                    'orders' => (int) ($row->orders ?? 0),
                    'sales' => (int) ($row->sales ?? 0),
                    'delivered' => (int) ($row->delivered ?? 0),
                    'cancelled' => (int) ($row->cancelled ?? 0),
                ];
            })
            ->reverse()
            ->values();
    }
}
