<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'type', 'value', 'min_order', 'expires_at', 'is_active'])]
class Coupon extends Model
{
    public const TYPE_FIXED = 'fixed';

    public const TYPE_PERCENT = 'percent';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_order' => 'integer',
            'expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function isValidFor(int $subtotal): bool
    {
        return $this->is_active
            && $subtotal >= $this->min_order
            && ($this->expires_at === null || $this->expires_at->endOfDay()->isFuture());
    }

    /**
     * Discount in taka, never more than the subtotal.
     */
    public function discountFor(int $subtotal): int
    {
        $discount = $this->type === self::TYPE_PERCENT
            ? (int) floor($subtotal * min($this->value, 100) / 100)
            : $this->value;

        return min($discount, $subtotal);
    }
}
