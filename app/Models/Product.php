<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id', 'brand_id', 'name', 'slug', 'sku', 'regular_price', 'sale_price', 'stock',
    'short_description', 'description', 'image', 'is_featured', 'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Price used by imported products that have no real price yet.
     */
    public const PLACEHOLDER_PRICE = 1;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'regular_price' => 'integer',
            'sale_price' => 'integer',
            'stock' => 'integer',
            'rating' => 'float',
            'reviews_count' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Recalculate the cached rating from approved reviews.
     */
    public function refreshRating(): void
    {
        $stats = $this->reviews()->approved()->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();

        $this->forceFill([
            'reviews_count' => (int) $stats->total,
            'rating' => round((float) $stats->average, 1),
        ])->save();
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /**
     * The price a customer actually pays.
     *
     * @return Attribute<int, never>
     */
    protected function price(): Attribute
    {
        return Attribute::get(fn (): int => $this->sale_price ?: $this->regular_price);
    }

    /**
     * Imported products without a known price were stored at ৳1. They stay listed but cannot be ordered
     * until the admin sets a real price.
     *
     * @return Attribute<bool, never>
     */
    protected function hasPrice(): Attribute
    {
        return Attribute::get(fn (): bool => $this->regular_price > self::PLACEHOLDER_PRICE);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Order by the effective selling price.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeOrderByPrice(Builder $query, string $direction = 'asc'): void
    {
        $query->orderByRaw('COALESCE(sale_price, regular_price) '.($direction === 'desc' ? 'desc' : 'asc'));
    }
}
