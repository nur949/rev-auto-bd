<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Headline numbers, sales trend and recent activity.
     */
    public function __invoke(): JsonResponse
    {
        $validOrders = Order::where('status', '!=', OrderStatus::Cancelled);

        $daily = (clone $validOrders)
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as day, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('day')
            ->pluck('revenue', 'day');

        $trend = collect(range(13, 0))->map(function (int $daysAgo) use ($daily) {
            $day = now()->subDays($daysAgo)->toDateString();

            return ['day' => $day, 'revenue' => (int) ($daily[$day] ?? 0)];
        });

        $topProducts = OrderItem::selectRaw('product_name, SUM(quantity) as sold, SUM(total) as revenue')
            ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::Cancelled))
            ->groupBy('product_name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->product_name,
                'sold' => (int) $row->sold,
                'revenue' => (int) $row->revenue,
            ]);

        return response()->json([
            'stats' => [
                'revenue' => (int) (clone $validOrders)->sum('total'),
                'orders' => Order::count(),
                'pending_orders' => Order::where('status', OrderStatus::Pending)->count(),
                'products' => Product::count(),
                'customers' => User::where('is_admin', false)->count(),
                'low_stock' => Product::where('stock', '<=', 5)->count(),
            ],
            'status_breakdown' => collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status) => [
                $status->value => Order::where('status', $status)->count(),
            ]),
            'trend' => $trend,
            'top_products' => $topProducts,
            'recent_orders' => OrderResource::collection(Order::withCount('items')->latest()->limit(6)->get()),
            'low_stock_products' => ProductResource::collection(
                Product::where('stock', '<=', 5)->orderBy('stock')->limit(6)->get()
            ),
        ]);
    }
}
