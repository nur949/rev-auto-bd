<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * Paginated orders with status filter and search.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::withCount('items')
            ->when($request->query('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->query('search'), function ($query, string $search) {
                $query->where(fn ($q) => $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    /**
     * Order detail.
     */
    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load('items.product', 'user'));
    }

    /**
     * Change the order status. Cancelling returns stock.
     */
    public function update(Request $request, Order $order): OrderResource
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $status = OrderStatus::from($validated['status']);

        DB::transaction(function () use ($order, $status) {
            $wasCancelled = $order->status === OrderStatus::Cancelled;
            $isCancelled = $status === OrderStatus::Cancelled;

            if ($wasCancelled !== $isCancelled) {
                foreach ($order->items()->with('product')->get() as $item) {
                    $isCancelled
                        ? $item->product?->increment('stock', $item->quantity)
                        : $item->product?->decrement('stock', $item->quantity);
                }
            }

            $order->update(['status' => $status]);
        });

        return new OrderResource($order->load('items.product', 'user'));
    }
}
