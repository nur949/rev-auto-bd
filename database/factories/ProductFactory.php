<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucwords(fake()->unique()->words(3, true));
        $price = fake()->numberBetween(300, 9000);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'sku' => 'RM-'.fake()->unique()->numerify('#####'),
            'regular_price' => $price,
            'sale_price' => null,
            'stock' => fake()->numberBetween(5, 50),
            'short_description' => fake()->sentence(),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'image' => 'images/placeholder.jpg',
            'is_featured' => false,
            'is_active' => true,
        ];
    }

    /**
     * Product with a discounted sale price.
     */
    public function onSale(): static
    {
        return $this->state(fn (array $attributes) => [
            'sale_price' => (int) round($attributes['regular_price'] * 0.8),
        ]);
    }

    /**
     * Product with no stock left.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }
}
