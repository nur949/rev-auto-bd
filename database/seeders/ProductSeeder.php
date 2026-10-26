<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ProductSeeder extends Seeder
{
    /**
     * Seed demo products (with local images) from the bundled catalog.
     */
    public function run(): void
    {
        $catalog = json_decode(File::get(database_path('seeders/data/catalog.json')), true);
        $categoryIds = Category::pluck('id', 'slug');
        $toJpg = fn (?string $path) => $path ? preg_replace('/\.\w+$/', '.jpg', $path) : null;

        foreach ($catalog['products'] as $index => $item) {
            $product = Product::updateOrCreate(['slug' => $item['slug']], [
                'category_id' => $categoryIds[$item['subcategory'] ?? $item['category']] ?? $categoryIds[$item['category']],
                'name' => $item['title'],
                'sku' => $item['sku'],
                'regular_price' => $item['regular_price'],
                'sale_price' => $item['sale_price'] && $item['sale_price'] < $item['regular_price'] ? $item['sale_price'] : null,
                'stock' => $item['stock'],
                'short_description' => $item['short_description'],
                'description' => $item['description'],
                'image' => $toJpg($item['image']),
                'is_featured' => $index % 5 === 0,
                'is_active' => true,
            ]);

            $product->images()->delete();

            foreach ($item['gallery'] as $position => $path) {
                $product->images()->create(['path' => $toJpg($path), 'sort_order' => $position]);
            }
        }
    }
}
