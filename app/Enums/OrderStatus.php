<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Hold = 'hold';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    /**
     * Human readable label.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Tabler colour name for the admin status badge.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'yellow',
            self::Confirmed => 'blue',
            self::Processing => 'cyan',
            self::Hold => 'orange',
            self::Shipped => 'indigo',
            self::Delivered => 'green',
            self::Cancelled => 'red',
            self::Returned => 'secondary',
        };
    }

    /**
     * Orders in these statuses no longer hold stock.
     */
    public function releasesStock(): bool
    {
        return in_array($this, [self::Cancelled, self::Returned], true);
    }

    /**
     * Statuses that count as a confirmed sale for agent efficiency.
     *
     * @return list<self>
     */
    public static function approved(): array
    {
        return [self::Confirmed, self::Processing, self::Shipped, self::Delivered];
    }
}
