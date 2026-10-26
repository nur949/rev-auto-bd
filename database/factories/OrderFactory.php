<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $zone = fake()->randomElement(['inside_dhaka', 'outside_dhaka']);
        $shipping = config("shop.shipping.{$zone}.cost");
        $subtotal = fake()->numberBetween(500, 8000);
        $createdAt = fake()->dateTimeBetween('-13 days');

        return [
            'user_id' => User::factory(),
            'order_number' => 'RM'.$createdAt->format('ymd').strtoupper(Str::random(5)),
            'customer_name' => fake()->name(),
            'phone' => '017'.fake()->numerify('########'),
            'email' => fake()->safeEmail(),
            'address' => fake()->streetAddress(),
            'city' => $zone === 'inside_dhaka' ? 'Dhaka' : fake()->randomElement(['Chattogram', 'Sylhet', 'Khulna', 'Rajshahi']),
            'shipping_zone' => $zone,
            'note' => null,
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'total' => $subtotal + $shipping,
            'status' => fake()->randomElement(OrderStatus::cases()),
            'payment_method' => 'cod',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    /**
     * Order that has not been processed yet.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Pending,
        ]);
    }
}
