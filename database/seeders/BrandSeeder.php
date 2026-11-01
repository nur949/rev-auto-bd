<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    /**
     * Brand name => pattern matched against the start of a product title, for products the catalog left unbranded.
     *
     * @var array<string, string>
     */
    private const TITLE_PATTERNS = [
        '3M' => '/^3M\b/i',
        'Aisin' => '/^Aisin\b/i',
        'Bullsone' => '/^Bullsone/i',
        'Caltex' => '/^Caltex\b/i',
        'Carall' => '/^Carall\b/i',
        'Champion' => '/^Champion\b/i',
        'Denckermann' => '/^Denckermann\b/i',
        'Denso' => '/^Denso\b/i',
        'Dipetane' => '/^Dipetane\b/i',
        'Dyno Tab' => '/^Dyno ?Tab\b/i',
        'Grasse' => '/^Grasse\b/i',
        'Kangaroo' => '/^Kangaroo\b/i',
        'Liqui Moly' => '/^Liqui Moly\b/i',
        'Little Trees' => '/^Little Trees?\b/i',
        'Mobil 1' => '/^Mobil ?1\b/i',
        'My Romance' => '/^My Romance\b/i',
        'Rain-X' => '/^Rain-X\b/i',
        'SGS' => '/^SGS\b/i',
        'Shell' => '/^Shell\b/i',
        'Soft99' => '/^Soft ?99\b/i',
        'STP' => '/^STP\b/i',
        'Toyota' => '/^Toyota\b/i',
    ];

    /**
     * Brands named in the catalog come first; products it left unbranded are matched by title.
     * Logos ship in public/images/brands/{slug}.png and are only applied where the admin has not set one.
     * Nothing is removed, so this is safe to run again on a live shop.
     */
    public function run(): void
    {
        $catalog = json_decode(File::get(database_path('seeders/data/catalog.json')), true);
        $brandBySlug = collect($catalog['products'])->filter(fn (array $item) => filled($item['brand'] ?? null))->pluck('brand', 'slug');

        $brands = collect();

        Product::whereNull('brand_id')->select(['id', 'slug', 'name'])->chunkById(200, function (Collection $products) use ($brands, $brandBySlug) {
            foreach ($products as $product) {
                $name = $brandBySlug[$product->slug]
                    ?? collect(self::TITLE_PATTERNS)->search(fn (string $pattern) => preg_match($pattern, $product->name) === 1);

                if (! is_string($name)) {
                    continue;
                }

                // Only brands that actually stock something are created.
                $brand = $brands[$name] ??= Brand::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => 0]);
                $product->update(['brand_id' => $brand->id]);
            }
        });

        $this->applyLogos();
    }

    private function applyLogos(): void
    {
        Brand::whereNull('logo')->each(function (Brand $brand) {
            $path = "images/brands/{$brand->slug}.png";

            if (File::exists(public_path($path))) {
                $brand->update(['logo' => $path]);
            }
        });
    }
}
