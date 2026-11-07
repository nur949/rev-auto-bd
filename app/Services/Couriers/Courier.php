<?php

namespace App\Services\Couriers;

use App\Models\Order;

interface Courier
{
    public function label(): string;

    public function isConfigured(): bool;

    /**
     * @return array{consignment_id: string, tracking_code: string, status: string}
     *
     * @throws CourierException
     */
    public function book(Order $order): array;

    public function trackingUrl(Order $order): ?string;
}
