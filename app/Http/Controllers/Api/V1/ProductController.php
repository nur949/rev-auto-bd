<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductController extends Controller
{
    /**
     * Filterable, paginated product listing.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc,name,discount'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $query = Product::active()->with('category');

        if (! empty($validated['category'])) {
            $category = Category::where('slug', $validated['category'])->firstOrFail();
            $query->whereIn('category_id', $category->descendantIds());
        }

        if (! empty($validated['search'])) {
            $term = '%'.$validated['search'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term));
        }

        if (isset($validated['min_price'])) {
            $query->whereRaw('COALESCE(sale_price, regular_price) >= ?', [$validated['min_price']]);
        }

        if (isset($validated['max_price'])) {
            $query->whereRaw('COALESCE(sale_price, regular_price) <= ?', [$validated['max_price']]);
        }

        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        match ($validated['sort'] ?? 'latest') {
            'price_asc' => $query->orderByPrice('asc'),
            'price_desc' => $query->orderByPrice('desc'),
            'name' => $query->orderBy('name'),
            'discount' => $query->orderByRaw('(regular_price - COALESCE(sale_price, regular_price)) / regular_price desc'),
            default => $query->latest('id'),
        };

        return ProductResource::collection($query->paginate($validated['per_page'] ?? 20)->withQueryString());
    }

    /**
     * Product detail with gallery and related products.
     */
    public function show(Product $product): JsonResource
    {
        abort_unless($product->is_active, 404);

        $product->load(['images', 'category.parent']);

        $related = Product::active()->with('category')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->inRandomOrder()
            ->limit(8)
            ->get();

        return (new ProductResource($product))->additional([
            'related' => ProductResource::collection($related),
        ]);
    }
}
