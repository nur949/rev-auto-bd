<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SearchController extends Controller
{
    /**
     * Products shown in the search dropdown.
     */
    private const PRODUCT_LIMIT = 6;

    /**
     * Categories and brands offered as popular searches.
     */
    private const POPULAR_LIMIT = 4;

    /**
     * The best stocked categories and brands, shown before the customer types anything.
     * Product counts move slowly, so the list is cached for ten minutes.
     */
    public function popular(): JsonResponse
    {
        $terms = Cache::remember('search.popular', now()->addMinutes(10), function () {
            $categories = Category::where('is_active', true)
                ->withCount(['products' => fn ($query) => $query->active()])
                ->orderByDesc('products_count')
                ->limit(self::POPULAR_LIMIT)
                ->get(['id', 'name', 'slug'])
                ->where('products_count', '>', 0)
                ->map(fn (Category $category) => ['type' => 'category', 'name' => $category->name, 'slug' => $category->slug, 'count' => $category->products_count]);

            $brands = Brand::where('is_active', true)
                ->withCount(['products' => fn ($query) => $query->active()])
                ->orderByDesc('products_count')
                ->limit(self::POPULAR_LIMIT)
                ->get(['id', 'name', 'slug'])
                ->where('products_count', '>', 0)
                ->map(fn (Brand $brand) => ['type' => 'brand', 'name' => $brand->name, 'slug' => $brand->slug, 'count' => $brand->products_count]);

            return $categories->concat($brands)->values()->all();
        });

        return response()->json(['terms' => $terms]);
    }

    /**
     * Instant suggestions for the header search: a few products plus matching categories and brands.
     */
    public function suggest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $term = trim($validated['q']);
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query = Product::active()->search($term);
        $total = (clone $query)->count();

        $products = $query
            ->select(['id', 'name', 'slug', 'sku', 'image', 'regular_price', 'sale_price', 'stock'])
            ->orderByRaw('stock > 0 desc')
            ->orderByRaw('name like ? desc', [addcslashes($term, '%_\\').'%'])
            ->orderBy('name')
            ->limit(self::PRODUCT_LIMIT)
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => ProductResource::url($product->image),
                'price' => $product->price,
                'regular_price' => $product->regular_price,
                'has_price' => $product->has_price,
                'in_stock' => $product->stock > 0,
            ]);

        return response()->json([
            'products' => $products,
            'total' => $total,
            'categories' => Category::where('is_active', true)->where('name', 'like', $like)->limit(3)->get(['id', 'name', 'slug']),
            'brands' => Brand::where('is_active', true)->where('name', 'like', $like)->limit(3)->get(['id', 'name', 'slug']),
        ]);
    }
}
