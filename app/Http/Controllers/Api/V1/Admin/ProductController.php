<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Paginated product list with search and filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $products = Product::with(['category', 'brand'])
            ->when($request->query('search'), function ($query, string $search) {
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            })
            ->when($request->query('category_id'), fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($request->query('brand_id'), fn ($query, $brandId) => $query->where('brand_id', $brandId))
            ->when($request->query('stock') === 'low', fn ($query) => $query->where('stock', '<=', 5))
            ->latest('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ProductResource::collection($products);
    }

    /**
     * Create a product.
     */
    public function store(SaveProductRequest $request): JsonResponse
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create([
                ...$this->attributes($request),
                'image' => $this->upload($request->file('image')),
            ]);

            $this->syncGallery($request, $product);

            return $product;
        });

        return (new ProductResource($product->load('images', 'category', 'brand')))->response()->setStatusCode(201);
    }

    /**
     * Show a product for editing.
     */
    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('images', 'category', 'brand'));
    }

    /**
     * Update a product.
     */
    public function update(SaveProductRequest $request, Product $product): ProductResource
    {
        DB::transaction(function () use ($request, $product) {
            $attributes = $this->attributes($request);

            if ($request->hasFile('image')) {
                $this->deleteFile($product->image);
                $attributes['image'] = $this->upload($request->file('image'));
            }

            $product->update($attributes);
            $this->syncGallery($request, $product);
        });

        return new ProductResource($product->refresh()->load('images', 'category', 'brand'));
    }

    /**
     * Delete a product and its uploaded files.
     */
    public function destroy(Product $product): JsonResponse
    {
        $this->deleteFile($product->image);
        $product->images->each(fn ($image) => $this->deleteFile($image->path));
        $product->delete();

        return response()->json(['message' => 'Product deleted.']);
    }

    /**
     * Validated scalar attributes with a generated slug.
     *
     * @return array<string, mixed>
     */
    private function attributes(SaveProductRequest $request): array
    {
        $data = $request->safe()->except(['image', 'gallery', 'remove_images']);
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    /**
     * Remove requested gallery images and append new uploads.
     */
    private function syncGallery(SaveProductRequest $request, Product $product): void
    {
        $product->images()
            ->whereIn('id', $request->input('remove_images', []))
            ->get()
            ->each(function ($image) {
                $this->deleteFile($image->path);
                $image->delete();
            });

        $position = (int) $product->images()->max('sort_order');

        foreach ($request->file('gallery', []) as $file) {
            $product->images()->create(['path' => $this->upload($file), 'sort_order' => ++$position]);
        }
    }

    /**
     * Store an upload on the public disk and return its public path.
     */
    private function upload(UploadedFile $file): string
    {
        return 'storage/'.$file->store('products', 'public');
    }

    /**
     * Delete a previously uploaded file. Seeded images under public/images are kept.
     */
    private function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/')) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}
