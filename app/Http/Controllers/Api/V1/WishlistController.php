<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WishlistController extends Controller
{
    /**
     * Products saved by the customer.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return ProductResource::collection(
            $request->user()->wishlist()->active()->with('category')->orderByPivot('created_at', 'desc')->get()
        );
    }

    /**
     * Add or remove a product from the wishlist.
     */
    public function toggle(Request $request, Product $product): JsonResponse
    {
        $result = $request->user()->wishlist()->toggle($product->id);

        return response()->json(['saved' => in_array($product->id, $result['attached'])]);
    }
}
