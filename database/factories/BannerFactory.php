<?php

namespace Database\Factories;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placement' => BannerPlacement::Hero,
            'category_id' => null,
            'title' => fake()->sentence(4),
            'image' => 'images/placeholder.jpg',
            'mobile_image' => null,
            'link' => '/shop',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Small promo shown next to a category rail on the home page.
     */
    public function forCategory(?Category $category = null): static
    {
        return $this->state(fn (array $attributes) => [
            'placement' => BannerPlacement::Category,
            'category_id' => $category?->id ?? Category::factory(),
        ]);
    }
}
