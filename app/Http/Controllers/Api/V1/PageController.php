<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\LandingPage;
use App\Models\Page;
use Illuminate\Http\JsonResponse;

class PageController extends Controller
{
    /**
     * A CMS page. Content was sanitised when the admin saved it.
     */
    public function show(string $slug): JsonResponse
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail(['title', 'slug', 'content', 'updated_at']);

        return response()->json(['data' => $page]);
    }

    public function landing(string $slug): JsonResponse
    {
        $landing = LandingPage::where('slug', $slug)->where('is_active', true)->with('product.images', 'product.brand', 'product.category')->firstOrFail();

        $landing->increment('views');

        return response()->json(['data' => [
            'type' => $landing->type,
            'title' => $landing->title,
            'slug' => $landing->slug,
            'headline' => $landing->headline,
            'sub_headline' => $landing->sub_headline,
            'video_url' => $landing->video_url,
            'content' => $landing->content,
            'features' => $landing->feature_list,
            'cta_text' => $landing->cta_text ?: 'Order now',
            'price' => $landing->isDonation() ? null : $landing->price,
            'offer_price' => $landing->offer_price,
            'goal_amount' => $landing->goal_amount,
            'raised_amount' => $landing->raised_amount,
            'donor_count' => $landing->donor_count,
            'preset_amounts' => $landing->preset_amounts,
            'product' => $landing->product && $landing->product->is_active ? new ProductResource($landing->product) : null,
        ]]);
    }
}
