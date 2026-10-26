<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isDetail = $request->routeIs('api.v1.products.show', 'api.v1.products.compare', 'api.v1.admin.products.show', 'api.v1.admin.products.store', 'api.v1.admin.products.update');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'category_id' => $this->category_id,
            'brand_id' => $this->brand_id,
            'regular_price' => $this->regular_price,
            'sale_price' => $this->sale_price,
            'price' => $this->price,
            'discount_percent' => $this->sale_price && $this->sale_price < $this->regular_price
                ? (int) round(100 - ($this->sale_price / $this->regular_price * 100))
                : 0,
            'stock' => $this->stock,
            'in_stock' => $this->stock > 0,
            'has_price' => $this->has_price,
            'rating' => $this->rating,
            'reviews_count' => $this->reviews_count,
            'is_featured' => $this->is_featured,
            'is_active' => $this->is_active,
            'image' => self::url($this->image),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => self::url($image->path),
            ])),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'category_name' => $this->whenLoaded('category', fn () => $this->category->name),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'short_description' => $this->when($isDetail, $this->short_description),
            'description' => $this->when($isDetail, $this->description),
            'created_at' => $this->created_at,
        ];
    }

    /**
     * Turn a stored public path into a root relative url.
     */
    public static function url(?string $path): ?string
    {
        return $path ? '/'.ltrim($path, '/') : null;
    }
}
