<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    /**
     * All brands with product counts.
     */
    public function index(): AnonymousResourceCollection
    {
        return BrandResource::collection(
            Brand::withCount('products')->orderBy('sort_order')->orderBy('name')->get()
        );
    }

    /**
     * Create a brand.
     */
    public function store(SaveBrandRequest $request): JsonResponse
    {
        $brand = Brand::create($this->attributes($request));

        return (new BrandResource($brand))->response()->setStatusCode(201);
    }

    /**
     * Update a brand.
     */
    public function update(SaveBrandRequest $request, Brand $brand): BrandResource
    {
        $attributes = $this->attributes($request);

        if (isset($attributes['logo'])) {
            $this->deleteFile($brand->logo);
        }

        $brand->update($attributes);

        return new BrandResource($brand);
    }

    /**
     * Delete a brand. Its products stay, without a brand.
     */
    public function destroy(Brand $brand): JsonResponse
    {
        $this->deleteFile($brand->logo);
        $brand->delete();

        return response()->json(['message' => 'Brand deleted.']);
    }

    /**
     * Validated attributes with generated slug and uploaded logo.
     *
     * @return array<string, mixed>
     */
    private function attributes(SaveBrandRequest $request): array
    {
        $data = $request->safe()->except('logo');
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('logo')) {
            $data['logo'] = 'storage/'.$request->file('logo')->store('brands', 'public');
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
