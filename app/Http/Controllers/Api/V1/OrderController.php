<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\ShippingZone;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Place a cash on delivery order (guest or signed in).
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $data = $request->validated();

        $order = DB::transaction(function () use ($data, $request) {
            $quantities = collect($data['items'])->pluck('quantity', 'product_id');

            $products = Product::active()
                ->whereIn('id', $quantities->keys())
                ->lockForUpdate()
                ->get();

            if ($products->count() !== $quantities->count()) {
                throw ValidationException::withMessages(['items' => 'Some products are no longer available.']);
            }

            foreach ($products as $product) {
                if (! $product->has_price) {
                    throw ValidationException::withMessages([
                        'items' => "\"{$product->name}\" has no price yet. Please call us to order it.",
                    ]);
                }

                if ($product->stock < $quantities[$product->id]) {
                    throw ValidationException::withMessages([
                        'items' => "Only {$product->stock} left of \"{$product->name}\".",
                    ]);
                }
            }

            $subtotal = $products->sum(fn (Product $product) => $product->price * $quantities[$product->id]);
            // The charge follows the district on the server; the client never chooses its own zone.
            $zone = ShippingZone::forDistrict($data['district']);
            $shipping = $subtotal >= config('shop.free_shipping_over') ? 0 : $zone->cost();

            $order = Order::create([
                ...collect($data)->except(['items', 'district'])->all(),
                'city' => $data['district'],
                'shipping_zone' => $zone->value,
                'user_id' => $request->user('sanctum')?->id,
                'order_number' => 'RAB'.now()->format('ymd').strtoupper(Str::random(5)),
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'total' => $subtotal + $shipping,
                'status' => OrderStatus::Pending,
                'payment_method' => 'cod',
            ]);

            foreach ($products as $product) {
                $quantity = $quantities[$product->id];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_image' => $product->image,
                    'price' => $product->price,
                    'quantity' => $quantity,
                    'total' => $product->price * $quantity,
                ]);

                $product->decrement('stock', $quantity);
            }

            return $order;
        });

        return (new OrderResource($order->load('items')))->response()->setStatusCode(201);
    }

    /**
     * Track an order with its number and the phone used at checkout.
     */
    public function track(Request $request): OrderResource
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string'],
            'phone' => ['required', 'string'],
        ]);

        $order = Order::where('order_number', $validated['order_number'])
            ->where('phone', $validated['phone'])
            ->with('items.product')
            ->firstOrFail();

        return new OrderResource($order);
    }
}
