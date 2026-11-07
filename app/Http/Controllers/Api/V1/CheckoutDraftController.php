<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ShippingZone;
use App\Http\Controllers\Controller;
use App\Models\BlockedEntry;
use App\Models\Customer;
use App\Models\IncompleteOrder;
use App\Models\Product;
use App\Support\Visitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutDraftController extends Controller
{
    /**
     * Save what a shopper has typed at checkout so staff can call them if they leave without ordering.
     * Product names and prices are read from the catalog; the browser only sends ids and quantities.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'district' => ['nullable', 'string', Rule::in(ShippingZone::districts())],
            'address' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $deviceId = Visitor::deviceId($request);

        if (BlockedEntry::isBlocked($request->ip(), $deviceId)) {
            return response()->json(['saved' => false]);
        }

        $quantities = collect($validated['items'])->pluck('quantity', 'product_id');
        $products = Product::active()->whereIn('id', $quantities->keys())->get(['id', 'name', 'regular_price', 'sale_price']);

        if ($products->isEmpty()) {
            return response()->json(['saved' => false]);
        }

        $cart = $products->map(fn (Product $product) => [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'quantity' => (int) $quantities[$product->id],
        ])->values()->all();

        $phone = Customer::normalizePhone($validated['phone']);

        IncompleteOrder::updateOrCreate(
            $deviceId ? ['device_id' => $deviceId] : ['phone' => $phone, 'device_id' => null],
            [
                'name' => $validated['customer_name'] ?? null,
                'phone' => $phone,
                'address' => $validated['address'] ?? null,
                'district' => $validated['district'] ?? null,
                'cart' => $cart,
                'cart_total' => collect($cart)->sum(fn (array $line) => $line['price'] * $line['quantity']),
                'ip' => $request->ip(),
            ],
        );

        return response()->json(['saved' => true]);
    }
}
