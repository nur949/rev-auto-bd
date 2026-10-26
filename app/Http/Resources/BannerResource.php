<?php

namespace App\Http\Resources;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Banner
 */
class BannerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'placement' => $this->placement,
            'category_id' => $this->category_id,
            'category_name' => $this->whenLoaded('category', fn () => $this->category?->name),
            'title' => $this->title,
            'image' => ProductResource::url($this->image),
            'mobile_image' => ProductResource::url($this->mobile_image),
            'link' => $this->link,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }
}
