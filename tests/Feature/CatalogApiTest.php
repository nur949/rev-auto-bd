<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_filter_includes_sub_category_products(): void
    {
        $parent = Category::factory()->create(['slug' => 'car-care']);
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $other = Category::factory()->create();

        $inParent = Product::factory()->for($parent)->create();
        $inChild = Product::factory()->for($child)->create();
        Product::factory()->for($other)->create();

        $ids = collect($this->getJson('/api/v1/products?category=car-care')->assertOk()->json('data'))->pluck('id');

        $this->assertEqualsCanonicalizing([$inParent->id, $inChild->id], $ids->all());
    }

    public function test_products_can_be_sorted_by_effective_price(): void
    {
        Product::factory()->create(['regular_price' => 500]);
        Product::factory()->create(['regular_price' => 2000, 'sale_price' => 300]);
        Product::factory()->create(['regular_price' => 900]);

        $prices = collect($this->getJson('/api/v1/products?sort=price_asc')->json('data'))->pluck('price');

        $this->assertSame([300, 500, 900], $prices->all());
    }

    public function test_hidden_products_are_not_listed_or_shown(): void
    {
        $hidden = Product::factory()->create(['is_active' => false]);

        $this->getJson('/api/v1/products')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/products/{$hidden->slug}")->assertNotFound();
    }

    public function test_product_detail_includes_description_and_related(): void
    {
        $product = Product::factory()->create(['regular_price' => 1000, 'sale_price' => 800]);
        Product::factory()->for($product->category)->create();

        $this->getJson("/api/v1/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.price', 800)
            ->assertJsonPath('data.discount_percent', 20)
            ->assertJsonStructure(['data' => ['description', 'images'], 'related'])
            ->assertJsonCount(1, 'related');
    }

    public function test_home_endpoint_returns_sections(): void
    {
        Product::factory()->count(2)->create();

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonStructure(['banners', 'categories', 'deals', 'sections', 'brands']);
    }

    public function test_wishlist_toggle(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/wishlist/{$product->id}")->assertJson(['saved' => true]);
        $this->getJson('/api/v1/wishlist')->assertJsonPath('data.0.id', $product->id);
        $this->postJson("/api/v1/wishlist/{$product->id}")->assertJson(['saved' => false]);
    }

    public function test_customer_can_register_and_fetch_profile(): void
    {
        $token = $this->postJson('/api/v1/auth/register', [
            'name' => 'Karim',
            'email' => 'karim@example.com',
            'password' => 'Secret-pass-77',
            'password_confirmation' => 'Secret-pass-77',
        ])->assertCreated()->json('token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'karim@example.com')
            ->assertJsonPath('data.is_admin', false);
    }

    public function test_registration_rejects_weak_passwords(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Karim',
            'email' => 'karim@example.com',
            'password' => 'weakpass1',
            'password_confirmation' => 'weakpass1',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_products_report_whether_they_have_a_price(): void
    {
        Product::factory()->create(['regular_price' => Product::PLACEHOLDER_PRICE]);

        $this->getJson('/api/v1/products')->assertJsonPath('data.0.has_price', false);
    }
}
