<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $items, array $overrides = []): array
    {
        return [
            'customer_name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'address' => 'House 1, Road 2, Banani',
            'district' => 'Dhaka',
            'items' => $items,
            ...$overrides,
        ];
    }

    public function test_guest_can_place_order_and_stock_is_reduced(): void
    {
        $product = Product::factory()->create(['regular_price' => 1000, 'sale_price' => 800, 'stock' => 5]);

        $response = $this->postJson('/api/v1/orders', $this->payload([
            ['product_id' => $product->id, 'quantity' => 2],
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.subtotal', 1600)
            ->assertJsonPath('data.shipping_cost', 80)
            ->assertJsonPath('data.total', 1680)
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'price' => 800, 'quantity' => 2]);
    }

    public function test_large_orders_get_free_shipping(): void
    {
        $product = Product::factory()->create(['regular_price' => 6000, 'stock' => 5]);

        $this->postJson('/api/v1/orders', $this->payload(
            [['product_id' => $product->id, 'quantity' => 1]],
            ['district' => 'Sylhet'],
        ))->assertCreated()->assertJsonPath('data.shipping_cost', 0);
    }

    public function test_delivery_charge_follows_the_district(): void
    {
        $product = Product::factory()->create(['regular_price' => 1000, 'stock' => 10]);
        $items = [['product_id' => $product->id, 'quantity' => 1]];

        foreach (['Dhaka' => [80, 'inside_dhaka'], 'Gazipur' => [100, 'nearby_dhaka'], 'Rangpur' => [130, 'outside_dhaka']] as $district => [$cost, $zone]) {
            $this->postJson('/api/v1/orders', $this->payload($items, ['district' => $district]))
                ->assertCreated()
                ->assertJsonPath('data.city', $district)
                ->assertJsonPath('data.shipping_zone', $zone)
                ->assertJsonPath('data.shipping_cost', $cost);
        }
    }

    public function test_client_cannot_pick_a_cheaper_zone_or_an_unknown_district(): void
    {
        $product = Product::factory()->create(['regular_price' => 1000, 'stock' => 10]);
        $items = [['product_id' => $product->id, 'quantity' => 1]];

        $this->postJson('/api/v1/orders', $this->payload($items, ['district' => 'Khulna', 'shipping_zone' => 'inside_dhaka']))
            ->assertCreated()
            ->assertJsonPath('data.shipping_cost', 130);

        $this->postJson('/api/v1/orders', $this->payload($items, ['district' => 'Atlantis']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('district');
    }

    public function test_order_is_rejected_when_stock_is_insufficient(): void
    {
        $product = Product::factory()->create(['stock' => 1]);

        $this->postJson('/api/v1/orders', $this->payload([
            ['product_id' => $product->id, 'quantity' => 3],
        ]))->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $product = Product::factory()->create();

        $this->postJson('/api/v1/orders', $this->payload(
            [['product_id' => $product->id, 'quantity' => 1]],
            ['phone' => '12345'],
        ))->assertUnprocessable()->assertJsonValidationErrors('phone');
    }

    public function test_signed_in_customer_order_is_linked_to_account(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        Sanctum::actingAs($user);

        $number = $this->postJson('/api/v1/orders', $this->payload([
            ['product_id' => $product->id, 'quantity' => 1],
        ]))->assertCreated()->json('data.order_number');

        $this->getJson('/api/v1/account/orders')
            ->assertOk()
            ->assertJsonPath('data.0.order_number', $number);
    }

    public function test_order_can_be_tracked_with_number_and_phone(): void
    {
        $order = Order::factory()->create(['phone' => '01811111111']);

        $this->getJson("/api/v1/orders/track?order_number={$order->order_number}&phone=01811111111")
            ->assertOk()
            ->assertJsonPath('data.order_number', $order->order_number);

        $this->getJson("/api/v1/orders/track?order_number={$order->order_number}&phone=01900000000")
            ->assertNotFound();
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/v1/account/orders/{$order->order_number}")->assertNotFound();
    }

    public function test_products_without_a_real_price_cannot_be_ordered(): void
    {
        $product = Product::factory()->create(['regular_price' => Product::PLACEHOLDER_PRICE, 'stock' => 5]);

        $this->postJson('/api/v1/orders', $this->payload([
            ['product_id' => $product->id, 'quantity' => 1],
        ]))->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->assertSame(0, Order::count());
    }

    public function test_removed_products_get_a_plain_message(): void
    {
        $this->postJson('/api/v1/orders', $this->payload([
            ['product_id' => 999999, 'quantity' => 1],
        ]))->assertUnprocessable()
            ->assertJsonPath('errors', ['items.0.product_id' => ['Some products in your cart are no longer available.']]);
    }
}
