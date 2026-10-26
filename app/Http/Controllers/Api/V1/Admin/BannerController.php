<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\BannerPlacement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBannerRequest;
use App\Http\Resources\BannerResource;
use App\Models\Banner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BannerController extends Controller
{
    /**
     * All banners in display order.
     */
    public function index(): AnonymousResourceCollection
    {
        return BannerResource::collection(
            Banner::with('category:id,name')->orderBy('placement')->orderBy('sort_order')->orderBy('id')->get()
        );
    }

    /**
     * Create a banner.
     */
    public function store(SaveBannerRequest $request): JsonResponse
    {
        $banner = Banner::create($this->attributes($request));

        return (new BannerResource($banner))->response()->setStatusCode(201);
    }

    /**
     * Update a banner, replacing uploaded images.
     */
    public function update(SaveBannerRequest $request, Banner $banner): BannerResource
    {
        $attributes = $this->attributes($request);

        foreach (['image', 'mobile_image'] as $field) {
            if (isset($attributes[$field])) {
                $this->deleteFile($banner->{$field});
            }
        }

        if ($request->boolean('remove_mobile_image') && ! isset($attributes['mobile_image'])) {
            $this->deleteFile($banner->mobile_image);
            $attributes['mobile_image'] = null;
        }

        $banner->update($attributes);

        return new BannerResource($banner);
    }

    /**
     * Delete a banner and its images.
     */
    public function destroy(Banner $banner): JsonResponse
    {
        $this->deleteFile($banner->image);
        $this->deleteFile($banner->mobile_image);
        $banner->delete();

        return response()->json(['message' => 'Banner deleted.']);
    }

    /**
     * Validated attributes with uploaded images.
     *
     * @return array<string, mixed>
     */
    private function attributes(SaveBannerRequest $request): array
    {
        $data = $request->safe()->except(['image', 'mobile_image', 'remove_mobile_image']);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($data['placement'] === BannerPlacement::Hero->value) {
            $data['category_id'] = null;
        }
        $data['is_active'] = $request->boolean('is_active', true);

        foreach (['image', 'mobile_image'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = 'storage/'.$request->file($field)->store('banners', 'public');
            }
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
