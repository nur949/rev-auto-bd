<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const LOW_STOCK = 5;

    private const TREND_DAYS = 14;

    public function __invoke(Request $request): View
    {
        $sales = Order::where('status', '!=', OrderStatus::Cancelled);

        $totals = (clone $sales)->selectRaw(
            'SUM(CASE WHEN created_at >= ? THEN total ELSE 0 END) as today,
             SUM(CASE WHEN created_at >= ? THEN total ELSE 0 END) as month,
             SUM(CASE WHEN created_at >= ? AND created_at < ? THEN total ELSE 0 END) as last_month,
             SUM(total) as lifetime',
            [today(), now()->startOfMonth(), now()->subMonthNoOverflow()->startOfMonth(), now()->startOfMonth()],
        )->first();

        $orderCounts = Order::selectRaw(
            'COUNT(*) as total, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as today, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending',
            [today(), OrderStatus::Pending->value],
        )->first();

        $stats = [
            'today_sales' => (int) $totals->today,
            'month_sales' => (int) $totals->month,
            'last_month_sales' => (int) $totals->last_month,
            'lifetime_sales' => (int) $totals->lifetime,
            'orders' => (int) $orderCounts->total,
            'today_orders' => (int) $orderCounts->today,
            'pending_orders' => (int) $orderCounts->pending,
            'customers' => Customer::count(),
            'products' => Product::count(),
            'low_stock' => Product::where('stock', '<=', self::LOW_STOCK)->count(),
        ];

        $daily = (clone $sales)
            ->where('created_at', '>=', today()->subDays(self::TREND_DAYS - 1))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders, SUM(total) as sales')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $trend = collect(range(self::TREND_DAYS - 1, 0))->map(function (int $daysAgo) use ($daily) {
            $day = today()->subDays($daysAgo);
            $row = $daily[$day->toDateString()] ?? null;

            return ['day' => $day, 'orders' => (int) ($row->orders ?? 0), 'sales' => (int) ($row->sales ?? 0)];
        });

        $statusBreakdown = Order::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $topProducts = OrderItem::query()
            ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::Cancelled)->where('created_at', '>=', today()->subDays(29)))
            ->selectRaw('product_id, product_name, SUM(quantity) as sold, SUM(total) as revenue')
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'trend' => $trend,
            'trendMax' => max(1, $trend->max('sales')),
            'statusBreakdown' => $statusBreakdown,
            'topProducts' => $topProducts,
            'latestOrders' => Order::visibleTo($request->user())->withCount('items')->latest()->limit(8)->get(),
            'lowStock' => Product::where('stock', '<=', self::LOW_STOCK)->orderBy('stock')->limit(6)->get(['id', 'name', 'sku', 'stock', 'image']),
            'greeting' => match (true) {
                now()->hour < 12 => 'Good morning',
                now()->hour < 17 => 'Good afternoon',
                default => 'Good evening',
            },
        ]);
    }
}
