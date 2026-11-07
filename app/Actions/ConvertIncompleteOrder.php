<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\ShippingZone;
use App\Models\Customer;
use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ConvertIncompleteOrder
{
    /**
     * Turn an abandoned checkout into a pending order. Prices come from the catalog, never from the saved cart,
     * and only items that still have a price and stock are kept. Returns null when nothing can be ordered.
     */
    public function handle(IncompleteOrder $incomplete, ?int $agentId = null): ?Order
    {
        $quantities = collect($incomplete->cart ?? [])
            ->filter(fn ($line) => is_array($line) && isset($line['product_id']))
            ->mapWithKeys(fn (array $line) => [(int) $line['product_id'] => max(1, min(99, (int) ($line['quantity'] ?? 1)))]);

        $phone = Customer::normalizePhone((string) $incomplete->phone);

        if (strlen($phone) < 11 || $quantities->isEmpty()) {
            return null;
        }

        return DB::transaction(function () use ($incomplete, $agentId, $quantities, $phone) {
            $products = Product::active()->whereIn('id', $quantities->keys())->lockForUpdate()->get()
                ->filter(fn (Product $product) => $product->has_price && $product->stock >= $quantities[$product->id]);

            if ($products->isEmpty()) {
                return null;
            }

            $name = $incomplete->name ?: 'Customer';
            $district = in_array($incomplete->district, ShippingZone::districts(), true) ? $incomplete->district : 'Dhaka';
            $zone = ShippingZone::forDistrict($district);
            $subtotal = $products->sum(fn (Product $product) => $product->price * $quantities[$product->id]);
            $shipping = $subtotal >= config('shop.free_shipping_over') ? 0 : $zone->cost();

            $customer = Customer::firstOrCreate(['phone' => $phone], [
                'name' => $name,
                'address' => $incomplete->address,
                'district' => $district,
            ]);

            $missing = array_filter([
                $incomplete->name ? null : 'name',
                $incomplete->address ? null : 'address',
                $incomplete->district ? null : 'district',
            ]);

            $order = Order::create([
                'customer_id' => $customer->id,
                'order_number' => Order::generateNumber(),
                'customer_name' => $name,
                'phone' => $phone,
                'address' => $incomplete->address ?: 'Confirm on call',
                'city' => $district,
                'shipping_zone' => $zone->value,
                'note' => trim('Recovered from an abandoned checkout.'.($missing ? ' Confirm '.implode(', ', $missing).' on the call.' : '')),
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'total' => $subtotal + $shipping,
                'status' => OrderStatus::Pending,
                'payment_method' => 'cod',
                'ip' => $incomplete->ip,
                'device_id' => $incomplete->device_id,
            ]);

            if ($agentId) {
                $order->forceFill(['assigned_to' => $agentId, 'assigned_at' => now()])->save();
            }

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

            $incomplete->delete();

            return $order;
        });
    }
}
