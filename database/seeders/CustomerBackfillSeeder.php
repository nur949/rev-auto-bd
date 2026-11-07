<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class CustomerBackfillSeeder extends Seeder
{
    /**
     * Creates one customer per phone from existing orders and links those orders. Safe to run again.
     */
    public function run(): void
    {
        Order::whereNull('customer_id')
            ->orderBy('id')
            ->chunkById(200, function (Collection $orders) {
                foreach ($orders as $order) {
                    $phone = Customer::normalizePhone($order->phone);

                    $customer = Customer::firstOrCreate(['phone' => $phone], [
                        'name' => $order->customer_name,
                        'email' => $order->email,
                        'address' => $order->address,
                        'district' => $order->city,
                    ]);

                    $order->forceFill(['customer_id' => $customer->id])->saveQuietly();
                }
            });
    }
}
