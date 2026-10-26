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
            'brands' => ['nullable', 'string', 'max:500'],
            'search' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'on_sale' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc,name,discount,rating'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $query = Product::active()->with(['category', 'brand']);

        if (! empty($validated['category'])) {
            $category = Category::where('slug', $validated['category'])->firstOrFail();
            $query->whereIn('category_id', $category->descendantIds());
        }

        if (! empty($validated['brands'])) {
            $slugs = array_slice(array_filter(explode(',', $validated['brands'])), 0, 30);
            $query->whereHas('brand', fn ($q) => $q->whereIn('slug', $slugs)->where('is_active', true));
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

        if ($request->boolean('on_sale')) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'regular_price');
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        match ($validated['sort'] ?? 'latest') {
            'price_asc' => $query->orderByPrice('asc'),
            'price_desc' => $query->orderByPrice('desc'),
            'name' => $query->orderBy('name'),
            'discount' => $query->orderByRaw('(regular_price - COALESCE(sale_price, regular_price)) * 1.0 / regular_price desc'),
            'rating' => $query->orderByDesc('rating')->orderByDesc('reviews_count'),
            default => $query->latest('id'),
        };

        return ProductResource::collection($query->paginate($validated['per_page'] ?? 20)->withQueryString());
    }

    /**
     * Up to four products for the compare table, in the requested order.
     */
    public function compare(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:4'],
            'ids.*' => ['integer'],
        ]);

        $products = Product::active()
            ->with(['category', 'brand'])
            ->whereKey($validated['ids'])
            ->get()
            ->sortBy(fn (Product $product) => array_search($product->id, $validated['ids']))
            ->values();

        return ProductResource::collection($products);
    }

    /**
     * Product detail with gallery and related products.
     */
    public function show(Request $request, Product $product): JsonResource
    {
        abort_unless($product->is_active, 404);

        $product->load(['images', 'category.parent', 'brand']);

        $user = $request->user('sanctum');
        $canReview = $user
            && ! $product->reviews()->where('user_id', $user->id)->exists()
            && ReviewController::hasBought($user, $product);

        $related = Product::active()->with('category')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->inRandomOrder()
            ->limit(8)
            ->get();

        return (new ProductResource($product))->additional([
            'related' => ProductResource::collection($related),
            'can_review' => $canReview,
        ]);
    }
}
