<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BrandController extends Controller
{
    /**
     * Active brands with their active product counts.
     */
    public function index(): AnonymousResourceCollection
    {
        $brands = Brand::listed()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->get();

        return BrandResource::collection($brands);
    }

    /**
     * Single active brand.
     */
    public function show(Brand $brand): BrandResource
    {
        abort_unless($brand->is_active, 404);

        return new BrandResource($brand);
    }
}
