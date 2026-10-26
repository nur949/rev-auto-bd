<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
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

        $lubricantCategories = Category::whereIn('slug', ['engine-oil', 'fluids', 'coolant', 'additives'])
            ->where('is_active', true)
            ->get();

        $lubricants = Product::active()->with('category')
            ->whereIn('category_id', $lubricantCategories->flatMap(fn (Category $category) => $category->descendantIds()))
            ->orderByRaw('category_id = ? desc', [$lubricantCategories->firstWhere('slug', 'engine-oil')?->id ?? 0])
            ->latest('id')
            ->limit(12)
            ->get();

        return response()->json([
            'categories' => CategoryResource::collection($categories),
            'lubricants' => [
                'categories' => CategoryResource::collection($lubricantCategories),
                'products' => ProductResource::collection($lubricants),
            ],
            'featured' => ProductResource::collection(
                Product::active()->with('category')->where('is_featured', true)->inRandomOrder()->limit(10)->get()
            ),
            'deals' => ProductResource::collection(
                Product::active()->with('category')->whereNotNull('sale_price')
                    ->orderByRaw('(regular_price - sale_price) / regular_price desc')
                    ->limit(10)->get()
            ),
            'sections' => $sections,
        ]);
    }
}
