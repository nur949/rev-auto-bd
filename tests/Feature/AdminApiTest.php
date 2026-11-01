<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_cannot_access_admin_api(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }

    public function test_guests_cannot_access_admin_api(): void
    {
        $this->getJson('/api/v1/admin/products')->assertUnauthorized();
    }

    public function test_admin_sees_dashboard(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        Order::factory()->count(3)->create();

        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.orders', 3)
            ->assertJsonCount(14, 'trend');
    }

    public function test_admin_can_create_product_with_images(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->admin()->create());
        $category = Category::factory()->create();

        $response = $this->post('/api/v1/admin/products', [
            'name' => 'LED Headlight H4',
            'sku' => 'RAB-LED-1',
            'category_id' => $category->id,
            'regular_price' => 2500,
            'sale_price' => 2200,
            'stock' => 10,
            'is_active' => '1',
            'is_featured' => '0',
            'image' => UploadedFile::fake()->image('main.jpg'),
            'gallery' => [UploadedFile::fake()->image('one.jpg')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('data.price', 2200)->assertJsonCount(1, 'data.images');

        $product = Product::firstWhere('sku', 'RAB-LED-1');
        Storage::disk('public')->assertExists(str_replace('storage/', '', $product->image));
    }

    public function test_sale_price_must_be_lower_than_regular_price(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create(['regular_price' => 1000]);

        $this->putJson("/api/v1/admin/products/{$product->id}", [
            'name' => $product->name,
            'sku' => $product->sku,
            'category_id' => $product->category_id,
            'regular_price' => 1000,
            'sale_price' => 1200,
            'stock' => 5,
        ])->assertUnprocessable()->assertJsonValidationErrors('sale_price');
    }

    public function test_cancelling_an_order_restocks_items(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create(['stock' => 4]);
        $order = Order::factory()->pending()->create();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 100,
            'quantity' => 3,
            'total' => 300,
        ]);

        $this->putJson("/api/v1/admin/orders/{$order->order_number}", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();

        $this->deleteJson("/api/v1/admin/categories/{$product->category_id}")->assertUnprocessable();
        $this->assertModelExists($product->category);
    }
}
