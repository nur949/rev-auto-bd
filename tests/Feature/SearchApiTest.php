<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_word_must_match_in_any_order(): void
    {
        $match = Product::factory()->create(['name' => 'Shell Helix Ultra 5W-30 4L']);
        Product::factory()->create(['name' => 'Shell Helix HX7 10W-40']);

        $this->getJson('/api/v1/search/suggest?q=5w-30 shell')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('products.0.id', $match->id);
    }

    public function test_category_names_and_symbols_in_the_term_still_find_products(): void
    {
        $category = Category::factory()->create(['name' => 'Oils & Fluids']);
        $oil = Product::factory()->for($category)->create(['name' => 'Shell Helix 4L']);
        Product::factory()->create(['name' => 'Car shampoo']);

        $this->getJson('/api/v1/search/suggest?q='.urlencode('Oils & Fluids'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('products.0.id', $oil->id);
    }

    public function test_like_wildcards_are_matched_literally(): void
    {
        Product::factory()->create(['name' => 'Car shampoo']);

        $this->getJson('/api/v1/search/suggest?q=%25%25')->assertJsonPath('total', 0);
        $this->getJson('/api/v1/products?search=_')->assertJsonCount(0, 'data');
    }

    public function test_suggestions_include_matching_categories_and_skip_hidden_products(): void
    {
        Category::factory()->create(['name' => 'Filter']);
        Product::factory()->create(['name' => 'Air filter A140', 'is_active' => false]);

        $this->getJson('/api/v1/search/suggest?q=filter')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('categories.0.name', 'Filter');
    }

    public function test_popular_lists_best_stocked_categories_and_brands(): void
    {
        $big = Category::factory()->create(['name' => 'Car Care']);
        $small = Category::factory()->create(['name' => 'Filter']);
        Category::factory()->create(['name' => 'Empty']);
        Product::factory()->count(3)->for($big)->create();
        Product::factory()->for($small)->create();
        Product::factory()->for($small)->create(['is_active' => false]);

        $terms = collect($this->getJson('/api/v1/search/popular')->assertOk()->json('terms'));

        $this->assertSame(['Car Care', 'Filter'], $terms->where('type', 'category')->pluck('name')->all());
        $this->assertSame([3, 1], $terms->where('type', 'category')->pluck('count')->all());
    }

    public function test_query_needs_two_characters(): void
    {
        $this->getJson('/api/v1/search/suggest?q=a')->assertUnprocessable();
    }
}
