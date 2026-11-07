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
    'category_id', 'brand_id', 'name', 'subtitle', 'badge', 'slug', 'sku', 'regular_price', 'sale_price', 'stock',
    'short_description', 'description', 'image', 'video_url', 'colors', 'sizes', 'is_featured', 'is_active',
    'is_hot_deal', 'is_flash_sale', 'is_new_arrival', 'is_best_seller', 'is_premium', 'is_wholesale',
    'is_imported', 'is_made_in_bd', 'is_gift_idea',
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
            'colors' => 'array',
            'sizes' => 'array',
            'views' => 'integer',
            'is_hot_deal' => 'boolean',
            'is_flash_sale' => 'boolean',
            'is_new_arrival' => 'boolean',
            'is_best_seller' => 'boolean',
            'is_premium' => 'boolean',
            'is_wholesale' => 'boolean',
            'is_imported' => 'boolean',
            'is_made_in_bd' => 'boolean',
            'is_gift_idea' => 'boolean',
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

    /**
     * Every word must appear in the name, SKU, category or brand, so "shell 5w-30" finds "Shell Helix Ultra 5W-30"
     * and "car perfume" finds every item in that category. Words made only of symbols, such as "&", are ignored.
     * LIKE wildcards typed by the customer are matched literally.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $words = array_filter(
            preg_split('/\s+/', trim($term), -1, PREG_SPLIT_NO_EMPTY),
            fn (string $word) => preg_match('/[\pL\pN]/u', $word) === 1,
        );

        if (! $words) {
            $query->whereRaw('1 = 0');

            return;
        }

        foreach (array_slice($words, 0, 6) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like))
                ->orWhereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', $like)));
        }
    }
}
