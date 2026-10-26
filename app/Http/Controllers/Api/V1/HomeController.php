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
     * Everything the home page needs in one request.
     */
    public function __invoke(): JsonResponse
    {
        $categories = Category::roots()->where('is_active', true)->get();

        $sections = $categories->map(function (Category $category) {
            $products = Product::active()->with('category')
                ->whereIn('category_id', $category->descendantIds())
                ->latest('id')
                ->limit(10)
                ->get();

            return [
                'category' => new CategoryResource($category),
                'products' => ProductResource::collection($products),
            ];
        })->filter(fn (array $section) => $section['products']->isNotEmpty())->values();

        $brands = Brand::listed()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->get()
            ->where('products_count', '>', 0)
            ->values();

        return response()->json([
            'banners' => BannerResource::collection(Banner::listed()->get()),
            'categories' => CategoryResource::collection($categories),
            'deals' => ProductResource::collection(
                Product::active()->with('category')->whereNotNull('sale_price')
                    ->orderByRaw('(regular_price - sale_price) / regular_price desc')
                    ->limit(10)->get()
            ),
            'sections' => $sections,
            'brands' => BrandResource::collection($brands),
        ]);
    }
}
