<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'user_id', 'customer_id', 'order_number', 'customer_name', 'phone', 'email', 'address', 'city',
    'shipping_zone', 'note', 'subtotal', 'shipping_cost', 'discount', 'coupon_code', 'total', 'status',
    'payment_method', 'ip', 'device_id', 'courier_name', 'consignment_id', 'tracking_code', 'courier_status',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'shipping_cost' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'assigned_at' => 'datetime',
            'assigned_to' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The call center agent the order is assigned to.
     *
     * @return BelongsTo<User, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<OrderComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(OrderComment::class)->latest();
    }

    /**
     * Use the order number in route model binding.
     */
    /**
     * RAB + date + five random characters. The unique index on order_number catches the rare clash.
     */
    public static function generateNumber(): string
    {
        return 'RAB'.now()->format('ymd').strtoupper(Str::random(5));
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    /**
     * Call agents without assign rights only ever see the orders handed to them.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->when($user->isScopedCallAgent(), fn (Builder $q) => $q->where('assigned_to', $user->id));
    }

    /**
     * Orders placed from a blocked IP or device. The null guards keep NOT (...) from dropping orders with no IP.
     *
     * @param  Builder<Order>  $query
     * @param  array{ip: list<string>, device: list<string>}  $blocked
     */
    public function scopeBlockedBy(Builder $query, array $blocked): void
    {
        $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $ip) => $ip->whereNotNull('ip')->whereIn('ip', $blocked['ip']))
            ->orWhere(fn (Builder $device) => $device->whereNotNull('device_id')->whereIn('device_id', $blocked['device'])));
    }

    public function isVisibleTo(User $user): bool
    {
        return ! $user->isScopedCallAgent() || $this->assigned_to === $user->id;
    }
}
