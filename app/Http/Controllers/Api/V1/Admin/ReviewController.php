<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    /**
     * Reviews for moderation, pending first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = $request->query('status');

        $reviews = Review::with(['user:id,name,email', 'product:id,name,slug'])
            ->when($status === 'pending', fn ($query) => $query->where('is_approved', false))
            ->when($status === 'approved', fn ($query) => $query->where('is_approved', true))
            ->orderBy('is_approved')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return ReviewResource::collection($reviews);
    }

    /**
     * Approve or hide a review.
     */
    public function update(Request $request, Review $review): ReviewResource
    {
        $validated = $request->validate(['is_approved' => ['required', 'boolean']]);

        DB::transaction(function () use ($review, $validated) {
            $review->update($validated);
            $review->product->refreshRating();
        });

        return new ReviewResource($review->load(['user:id,name,email', 'product:id,name,slug']));
    }

    /**
     * Delete a review.
     */
    public function destroy(Review $review): JsonResponse
    {
        DB::transaction(function () use ($review) {
            $review->delete();
            $review->product->refreshRating();
        });

        return response()->json(['message' => 'Review deleted.']);
    }
}
