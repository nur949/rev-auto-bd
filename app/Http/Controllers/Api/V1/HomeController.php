<?php

namespace App\Http\Controllers\Api\V1;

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
     * Number of category rails on the home page. The rest are reached through the category list.
     */
    private const RAILS = 4;

    /**
     * Everything the home page needs in one request.
     */
    public function __invoke(): JsonResponse
    {
        $categories = Category::roots()->where('is_active', true)->get();
        $sections = collect();

        foreach ($categories as $category) {
            $ids = $category->descendantIds();
            $category->setAttribute('products_count', Product::active()->whereIn('category_id', $ids)->count());

            if ($sections->count() < self::RAILS && $category->products_count > 0) {
                $sections->push([
                    'category' => new CategoryResource($category),
                    'products' => ProductResource::collection(
                        Product::active()->with('category')->whereIn('category_id', $ids)->latest('id')->limit(10)->get()
                    ),
                ]);
            }
        }

        $brands = Brand::listed()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->get()
            ->where('products_count', '>', 0)
            ->values();

        return response()->json([
            'banners' => BannerResource::collection(Banner::listed()->get()),
            'categories' => CategoryResource::collection($categories->where('products_count', '>', 0)->values()),
            'deals' => ProductResource::collection(
                Product::active()->with('category')->whereNotNull('sale_price')
                    ->orderByRaw('(regular_price - sale_price) / regular_price desc')
                    ->limit(8)->get()
            ),
            'sections' => $sections,
            'brands' => BrandResource::collection($brands),
        ]);
    }
}
