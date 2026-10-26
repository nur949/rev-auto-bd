<?php

namespace App\Http\Resources;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAdmin = $request->routeIs('api.v1.admin.*');

        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'body' => $this->body,
            'is_approved' => $this->when($isAdmin, $this->is_approved),
            'author' => $this->whenLoaded('user', fn () => $isAdmin
                ? $this->user->name
                : Str::of($this->user->name)->explode(' ')->first()),
            'author_email' => $this->when($isAdmin && $this->relationLoaded('user'), fn () => $this->user->email),
            'product' => $this->when($isAdmin && $this->relationLoaded('product'), fn () => [
                'id' => $this->product->id,
                'name' => $this->product->name,
                'slug' => $this->product->slug,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}
