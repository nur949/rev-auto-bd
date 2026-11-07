<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type', 'product_id', 'title', 'slug', 'headline', 'sub_headline', 'video_url', 'content', 'features',
    'offer_price', 'cta_text', 'goal_amount', 'raised_amount', 'preset_amounts', 'donor_count', 'is_active',
])]
class LandingPage extends Model
{
    public const TYPE_PRODUCT = 'product';

    public const TYPE_DONATION = 'donation';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offer_price' => 'integer',
            'goal_amount' => 'integer',
            'raised_amount' => 'integer',
            'donor_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isDonation(): bool
    {
        return $this->type === self::TYPE_DONATION;
    }

    /**
     * The offer price, falling back to the product's own price.
     *
     * @return Attribute<int, never>
     */
    protected function price(): Attribute
    {
        return Attribute::get(fn (): int => $this->offer_price ?? (int) $this->product?->price);
    }

    /**
     * @return Attribute<list<string>, never>
     */
    protected function featureList(): Attribute
    {
        return Attribute::get(fn (): array => array_values(array_filter(array_map('trim', explode("\n", (string) $this->features)))));
    }
}
