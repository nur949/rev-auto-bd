<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use Database\Seeders\BrandSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_unbranded_products_get_their_brand_from_the_title(): void
    {
        $shell = Product::factory()->create(['name' => 'SHELL HELIX ULTRA 5W-30 4L']);
        $trees = Product::factory()->create(['name' => 'Little Tree Fiber Can Black Ice']);
        $plain = Product::factory()->create(['name' => 'Microfiber cloth']);

        $this->seed(BrandSeeder::class);

        $this->assertSame('Shell', $shell->fresh()->brand->name);
        $this->assertSame('Little Trees', $trees->fresh()->brand->name);
        $this->assertNull($plain->fresh()->brand_id);
        $this->assertSame(['Little Trees', 'Shell'], Brand::orderBy('name')->pluck('name')->all());
    }

    public function test_an_existing_brand_and_logo_are_never_overwritten(): void
    {
        $custom = Brand::factory()->create(['name' => 'Shell', 'slug' => 'shell', 'logo' => 'uploads/brands/mine.png']);
        $other = Brand::factory()->create();
        $product = Product::factory()->create(['name' => 'Shell Helix HX7', 'brand_id' => $other->id]);

        $this->seed(BrandSeeder::class);

        $this->assertSame($other->id, $product->fresh()->brand_id);
        $this->assertSame('uploads/brands/mine.png', $custom->fresh()->logo);
    }

    public function test_bundled_logos_are_applied_to_brands_without_one(): void
    {
        Product::factory()->create(['name' => 'Denso Air Filter 1320']);

        $this->seed(BrandSeeder::class);

        $this->assertSame('images/brands/denso.png', Brand::firstWhere('slug', 'denso')->logo);
    }
}
