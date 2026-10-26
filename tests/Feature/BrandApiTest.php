<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BrandApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_can_be_filtered_by_several_brands(): void
    {
        $mobil = Brand::factory()->create(['slug' => 'mobil']);
        $denso = Brand::factory()->create(['slug' => 'denso']);

        $oil = Product::factory()->for($mobil)->create();
        $filter = Product::factory()->for($denso)->create();
        Product::factory()->create();

        $ids = collect($this->getJson('/api/v1/products?brands=mobil,denso')->assertOk()->json('data'))->pluck('id');

        $this->assertEqualsCanonicalizing([$oil->id, $filter->id], $ids->all());
    }

    public function test_hidden_brands_do_not_filter_or_show(): void
    {
        $hidden = Brand::factory()->create(['slug' => 'hidden', 'is_active' => false]);
        Product::factory()->for($hidden)->create();

        $this->getJson('/api/v1/products?brands=hidden')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/brands/hidden')->assertNotFound();
    }

    public function test_brand_list_counts_only_active_products(): void
    {
        $brand = Brand::factory()->create();
        Product::factory()->for($brand)->count(2)->create();
        Product::factory()->for($brand)->create(['is_active' => false]);

        $this->getJson('/api/v1/brands')->assertOk()->assertJsonPath('data.0.products_count', 2);
    }

    public function test_on_sale_filter_only_returns_discounted_products(): void
    {
        $sale = Product::factory()->onSale()->create();
        Product::factory()->create();

        $this->getJson('/api/v1/products?on_sale=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sale->id);
    }

    public function test_compare_returns_requested_products_in_order(): void
    {
        $first = Product::factory()->create();
        $second = Product::factory()->create();
        $hidden = Product::factory()->create(['is_active' => false]);

        $this->getJson("/api/v1/products/compare?ids[]={$second->id}&ids[]={$first->id}&ids[]={$hidden->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonStructure(['data' => [['short_description', 'brand_id', 'rating']]]);
    }

    public function test_compare_is_limited_to_four_products(): void
    {
        $this->getJson('/api/v1/products/compare?ids[]=1&ids[]=2&ids[]=3&ids[]=4&ids[]=5')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids');
    }

    public function test_home_includes_active_banners_and_brands_with_products(): void
    {
        Banner::factory()->create(['sort_order' => 2, 'title' => 'Second']);
        Banner::factory()->create(['sort_order' => 1, 'title' => 'First']);
        Banner::factory()->create(['is_active' => false]);

        Product::factory()->for(Brand::factory())->create();
        Brand::factory()->create();

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonCount(2, 'banners')
            ->assertJsonPath('banners.0.title', 'First')
            ->assertJsonCount(1, 'brands');
    }

    public function test_admin_can_create_brand_with_logo(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/admin/brands', [
            'name' => 'Liqui Moly',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 100),
        ])->assertCreated()->assertJsonPath('data.slug', 'liqui-moly');

        $this->assertCount(1, Storage::disk('public')->files('brands'));
    }

    public function test_deleting_a_brand_keeps_its_products(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $product = Product::factory()->for($brand = Brand::factory()->create())->create();

        $this->deleteJson("/api/v1/admin/brands/{$brand->id}")->assertOk();

        $this->assertNull($product->fresh()->brand_id);
    }

    public function test_banner_needs_a_wide_image_and_a_safe_link(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/admin/banners', [
            'placement' => 'hero',
            'title' => 'Monsoon care',
            'link' => 'javascript:alert(1)',
            'image' => UploadedFile::fake()->image('small.jpg', 800, 300),
        ])->assertUnprocessable()->assertJsonValidationErrors(['link', 'image']);

        $this->postJson('/api/v1/admin/banners', [
            'placement' => 'hero',
            'title' => 'Monsoon care',
            'link' => '/category/rainy-day-essentials',
            'image' => UploadedFile::fake()->image('wide.jpg', 1600, 500),
            'mobile_image' => UploadedFile::fake()->image('mobile.jpg', 800, 800),
        ])->assertCreated()->assertJsonPath('data.link', '/category/rainy-day-essentials');

        $this->assertCount(2, Storage::disk('public')->files('banners'));
    }

    public function test_customers_cannot_manage_brands_or_banners(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/admin/brands', ['name' => 'Nope'])->assertForbidden();
        $this->getJson('/api/v1/admin/banners')->assertForbidden();
    }
}
