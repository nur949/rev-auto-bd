<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BannerPlacement;
use App\Http\Controllers\Controller;
use App\Http\Resources\BannerResource;
use App\Http\Resources\BrandResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    /**
     * Number of category rails on the home page. The rest are reached through the category carousel.
     */
    private const RAILS = 4;

    /**
     * Promo banners shown above each category rail.
     */
    private const PROMOS_PER_RAIL = 2;

    /**
     * Everything the home page needs in one request.
     */
    public function __invoke(): JsonResponse
    {
        $categories = Category::roots()
            ->where('is_active', true)
            ->with(['children' => fn ($query) => $query->where('is_active', true)])
            ->get();

        $railCategories = collect();

        foreach ($categories as $category) {
            $ids = $category->descendantIds();
            $category->setAttribute('products_count', Product::active()->whereIn('category_id', $ids)->count());

            if ($railCategories->count() < self::RAILS && $category->products_count > 0) {
                $railCategories->put($category->id, $ids);
            }
        }

        $promos = Banner::listed()
            ->placedAt(BannerPlacement::Category)
            ->whereIn('category_id', $railCategories->keys())
            ->get()
            ->groupBy('category_id');

        $sections = $railCategories->map(function (array $ids, int $categoryId) use ($categories, $promos) {
            $category = $categories->firstWhere('id', $categoryId);
            $products = Product::active()->with(['category', 'brand'])->whereIn('category_id', $ids)->latest('id')->limit(10)->get();

            // Fallback promo when the admin has not uploaded one: the biggest price drop, else the newest item.
            $highlight = Product::active()->whereIn('category_id', $ids)->whereNotNull('sale_price')
                ->orderByRaw('(regular_price - sale_price) * 1.0 / regular_price desc')
                ->first() ?? $products->first();

            // The brands with the most products in this category, named on the category's mini banner.
            $brandNames = Brand::listed()
                ->withCount(['products' => fn ($query) => $query->active()->whereIn('category_id', $ids)])
                ->get()
                ->where('products_count', '>', 0)
                ->sortByDesc('products_count')
                ->take(3)
                ->pluck('name')
                ->values();

            return [
                'category' => new CategoryResource($category),
                'products' => ProductResource::collection($products),
                'promos' => BannerResource::collection($promos->get($categoryId, collect())->take(self::PROMOS_PER_RAIL)),
                'highlight' => $highlight ? new ProductResource($highlight) : null,
                'brand_names' => $brandNames,
            ];
        })->values();

        $brands = Brand::listed()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->get()
            ->where('products_count', '>', 0)
            ->values();

        return response()->json([
            'banners' => BannerResource::collection(Banner::listed()->placedAt(BannerPlacement::Hero)->get()),
            // Every active category shows on the home strip, including ones still being stocked.
            'categories' => CategoryResource::collection($categories->values()),
            'deals' => ProductResource::collection(
                Product::active()->with(['category', 'brand'])->whereNotNull('sale_price')
                    ->orderByRaw('(regular_price - sale_price) * 1.0 / regular_price desc')
                    ->limit(8)->get()
            ),
            'sections' => $sections,
            'brands' => BrandResource::collection($brands),
        ]);
    }
}
