<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * All categories (flat) with parent and product counts.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::with('parent')
            ->withCount('products')
            ->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL, sort_order, name')
            ->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Create a category.
     */
    public function store(SaveCategoryRequest $request): JsonResponse
    {
        $category = Category::create($this->attributes($request));

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    /**
     * Update a category.
     */
    public function update(SaveCategoryRequest $request, Category $category): CategoryResource
    {
        $attributes = $this->attributes($request);

        if (isset($attributes['image'])) {
            $this->deleteFile($category->image);
        }

        $category->update($attributes);

        return new CategoryResource($category);
    }

    /**
     * Delete an empty category.
     */
    public function destroy(Category $category): JsonResponse
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return response()->json([
                'message' => 'Move or delete its products and sub categories first.',
            ], 422);
        }

        $this->deleteFile($category->image);
        $category->delete();

        return response()->json(['message' => 'Category deleted.']);
    }

    /**
     * Validated attributes with generated slug and uploaded image.
     *
     * @return array<string, mixed>
     */
    private function attributes(SaveCategoryRequest $request): array
    {
        $data = $request->safe()->except('image');
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $data['image'] = 'storage/'.$request->file('image')->store('categories', 'public');
        }

        return $data;
    }

    /**
     * Delete a previously uploaded file.
     */
    private function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/')) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}
