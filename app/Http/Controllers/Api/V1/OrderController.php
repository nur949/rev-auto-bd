<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\ShippingZone;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\BlockedEntry;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\IncompleteOrder;
use App\Models\LandingPage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\FacebookConversions;
use App\Support\Visitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Place a cash on delivery order (guest or signed in).
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $phone = Customer::normalizePhone($data['phone']);
        $ip = $request->ip();
        $deviceId = Visitor::deviceId($request);

        $this->ensureAllowedToOrder($phone, $ip, $deviceId);

        $order = DB::transaction(function () use ($data, $request, $phone, $ip, $deviceId) {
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

            // A landing page offer only lowers the price of its own product, and only while the page is live.
            $offers = $this->landingOffers($data['landing'] ?? null);
            $unitPrice = fn (Product $product): int => min($product->price, $offers[$product->id] ?? $product->price);

            $subtotal = $products->sum(fn (Product $product) => $unitPrice($product) * $quantities[$product->id]);

            // The charge follows the district on the server; the client never chooses its own zone.
            $zone = ShippingZone::forDistrict($data['district']);
            $shipping = ShippingZone::costFor($zone, $subtotal);
            [$couponCode, $discount] = $this->applyCoupon($data['coupon_code'] ?? null, $subtotal);

            $customer = Customer::firstOrCreate(['phone' => $phone], [
                'name' => $data['customer_name'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'district' => $data['district'],
            ]);

            $order = Order::create([
                'customer_id' => $customer->id,
                'customer_name' => $data['customer_name'],
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'note' => $data['note'] ?? null,
                'city' => $data['district'],
                'shipping_zone' => $zone->value,
                'user_id' => $request->user('sanctum')?->id,
                'order_number' => Order::generateNumber(),
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'discount' => $discount,
                'coupon_code' => $couponCode,
                'total' => $subtotal + $shipping - $discount,
                'status' => OrderStatus::Pending,
                'payment_method' => 'cod',
                'ip' => $ip,
                'device_id' => $deviceId,
            ]);

            foreach ($products as $product) {
                $quantity = $quantities[$product->id];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_image' => $product->image,
                    'price' => $unitPrice($product),
                    'quantity' => $quantity,
                    'total' => $unitPrice($product) * $quantity,
                ]);

                $product->decrement('stock', $quantity);
            }

            return $order;
        });

        // The checkout is complete, so its abandoned-cart draft is no longer a lead.
        IncompleteOrder::where('phone', $phone)
            ->when($deviceId, fn ($query) => $query->orWhere('device_id', $deviceId))
            ->delete();

        $order->load('items');

        if (FacebookConversions::enabled()) {
            $userAgent = substr((string) $request->userAgent(), 0, 400);
            $source = $request->headers->get('referer');
            dispatch(fn () => app(FacebookConversions::class)->purchase($order, $ip, $userAgent, $source))->afterResponse();
        }

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    /**
     * Preview a coupon at checkout. The order itself recalculates the discount.
     */
    public function coupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'integer', 'min:0', 'max:10000000'],
        ]);

        [$code, $discount] = $this->applyCoupon($validated['code'], $validated['subtotal'], 'code');

        return response()->json(['code' => $code, 'discount' => $discount]);
    }

    /**
     * Look up an order by its number and the phone it was placed with.
     */
    public function track(Request $request): OrderResource
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string'],
            'phone' => ['required', 'string'],
        ]);

        $order = Order::where('order_number', $validated['order_number'])
            ->whereIn('phone', array_unique([$validated['phone'], Customer::normalizePhone($validated['phone'])]))
            ->with('items.product')
            ->firstOrFail();

        return new OrderResource($order);
    }

    /**
     * @return array<int, int> product id => offer price
     */
    private function landingOffers(?string $slug): array
    {
        if (! $slug) {
            return [];
        }

        $landing = LandingPage::where('slug', $slug)->where('is_active', true)->where('type', LandingPage::TYPE_PRODUCT)->first(['product_id', 'offer_price']);

        return $landing?->product_id && $landing->offer_price ? [$landing->product_id => $landing->offer_price] : [];
    }

    private function ensureAllowedToOrder(string $phone, ?string $ip, ?string $deviceId): void
    {
        $hotline = (string) Setting::get('hotline', '');
        $refusal = 'We cannot take this order online. Please call '.($hotline ?: 'us').' to order.';

        if (BlockedEntry::isBlocked($ip, $deviceId) || Customer::where('phone', $phone)->where('status', Customer::STATUS_BLOCKED)->exists()) {
            throw ValidationException::withMessages(['phone' => $refusal]);
        }

        if (Setting::get('duplicate_block_enabled') !== '1') {
            return;
        }

        $minutes = max(1, (int) Setting::get('duplicate_window_minutes', 30));

        $recent = Order::where('phone', $phone)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])
            ->exists();

        if ($recent) {
            $message = (string) Setting::get('duplicate_block_message', 'You placed an order a few minutes ago. Call {hotline} if you need to change it.');

            throw ValidationException::withMessages(['phone' => str_replace('{hotline}', $hotline, $message)]);
        }
    }

    /**
     * @return array{0: ?string, 1: int}
     */
    private function applyCoupon(?string $code, int $subtotal, string $field = 'coupon_code'): array
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return [null, 0];
        }

        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon || ! $coupon->is_active || ($coupon->expires_at && $coupon->expires_at->endOfDay()->isPast())) {
            throw ValidationException::withMessages([$field => 'This coupon code is not valid.']);
        }

        if (! $coupon->isValidFor($subtotal)) {
            throw ValidationException::withMessages([$field => 'This coupon needs an order of at least ৳'.number_format($coupon->min_order).'.']);
        }

        return [$coupon->code, $coupon->discountFor($subtotal)];
    }
}
