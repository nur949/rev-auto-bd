<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class ChangeOrderStatus
{
    /**
     * Moving into cancelled or returned puts the items back on the shelf; moving out takes them off again.
     */
    public function handle(Order $order, OrderStatus $status): void
    {
        DB::transaction(function () use ($order, $status) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === $status) {
                return;
            }

            if ($locked->status->releasesStock() !== $status->releasesStock()) {
                foreach ($locked->items()->with('product')->get() as $item) {
                    $status->releasesStock()
                        ? $item->product?->increment('stock', $item->quantity)
                        : $item->product?->decrement('stock', $item->quantity);
                }
            }

            $locked->update(['status' => $status]);
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
