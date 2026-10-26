<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    /**
     * Approved reviews for a product, newest first.
     */
    public function index(Product $product): AnonymousResourceCollection
    {
        abort_unless($product->is_active, 404);

        return ReviewResource::collection(
            $product->reviews()->approved()->with('user:id,name')->latest()->paginate(10)
        );
    }

    /**
     * Submit a review. It stays hidden until an admin approves it.
     */
    public function store(StoreReviewRequest $request, Product $product): JsonResponse
    {
        abort_unless($product->is_active, 404);

        $user = $request->user();

        if (! self::hasBought($user, $product)) {
            return response()->json(['message' => 'Only customers who received this product can review it.'], 403);
        }

        if ($product->reviews()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'You have already reviewed this product.'], 422);
        }

        $product->reviews()->create([
            ...$request->validated(),
            'user_id' => $user->id,
        ]);

        return response()->json(['message' => 'Thanks. Your review will appear after a quick check.'], 201);
    }

    /**
     * Whether the user has a delivered order containing the product.
     */
    public static function hasBought(User $user, Product $product): bool
    {
        return $user->orders()
            ->where('status', OrderStatus::Delivered)
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
            ->exists();
    }
}
