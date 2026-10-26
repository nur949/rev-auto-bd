<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HomePromoTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_promos_show_in_their_rail_and_not_in_the_slider(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();
        Banner::factory()->forCategory($category)->count(3)->create();
        Banner::factory()->create(['title' => 'Slider']);

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.title', 'Slider')
            ->assertJsonCount(2, 'sections.0.promos');
    }

    public function test_rail_highlight_falls_back_to_the_biggest_price_drop(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create(['regular_price' => 1000, 'sale_price' => 900]);
        $bigDrop = Product::factory()->for($category)->create(['regular_price' => 1000, 'sale_price' => 500]);
        Product::factory()->for($category)->create();

        $this->getJson('/api/v1/home')->assertJsonPath('sections.0.highlight.id', $bigDrop->id);
    }

    public function test_category_promo_needs_a_category(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/admin/banners', [
            'placement' => 'category',
            'title' => 'Wiper blades for the monsoon',
            'image' => UploadedFile::fake()->image('promo.jpg', 800, 400),
        ])->assertUnprocessable()->assertJsonValidationErrors('category_id');
    }

    public function test_admin_can_add_a_small_category_promo(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->admin()->create());
        $category = Category::factory()->create();

        $this->postJson('/api/v1/admin/banners', [
            'placement' => 'category',
            'category_id' => $category->id,
            'title' => 'Wiper blades for the monsoon',
            'image' => UploadedFile::fake()->image('promo.jpg', 800, 400),
        ])->assertCreated()->assertJsonPath('data.category_id', $category->id);
    }

    public function test_hero_banners_drop_any_category(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/admin/banners', [
            'placement' => 'hero',
            'category_id' => Category::factory()->create()->id,
            'title' => 'Eid sale',
            'image' => UploadedFile::fake()->image('wide.jpg', 1440, 480),
        ])->assertCreated()->assertJsonPath('data.category_id', null);
    }
}
