<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $password = env('ADMIN_PASSWORD');

            if (blank($password) || strlen($password) < 10) {
                throw new RuntimeException('Set a strong ADMIN_PASSWORD (10+ characters) in .env before seeding production.');
            }

            User::factory()->admin()->create([
                'name' => 'Rev Auto BD Admin',
                'email' => env('ADMIN_EMAIL', 'admin@revautobd.test'),
                'password' => $password,
            ]);

            $this->call([
                CategorySeeder::class,
                ProductSeeder::class,
                BrandSeeder::class,
                AdminAccessSeeder::class,
                StoreSettingsSeeder::class,
                CustomerBackfillSeeder::class,
            ]);

            return;
        }

        User::factory()->admin()->create([
            'name' => 'Rev Auto BD Admin',
            'email' => 'admin@revautobd.test',
        ]);

        $customer = User::factory()->create([
            'name' => 'Demo Customer',
            'email' => 'customer@revautobd.test',
            'phone' => '01712345678',
        ]);

        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
            BrandSeeder::class,
            AdminAccessSeeder::class,
            StoreSettingsSeeder::class,
            CustomerBackfillSeeder::class,
        ]);

        $products = Product::all();

        Order::factory(12)
            ->recycle($customer)
            ->create()
            ->each(function (Order $order) use ($products) {
                $subtotal = 0;

                foreach ($products->random(rand(1, 3)) as $product) {
                    $quantity = rand(1, 2);
                    $subtotal += $product->price * $quantity;

                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_image' => $product->image,
                        'price' => $product->price,
                        'quantity' => $quantity,
                        'total' => $product->price * $quantity,
                    ]);
                }

                $order->update(['subtotal' => $subtotal, 'total' => $subtotal + $order->shipping_cost]);
            });
    }
}
