<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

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
        $subtotal = fake()->numberBetween(100000, 2000000);
        $discountPercentage = fake()->randomElement([0, 10, 20, 30]);
        $discountAmount = (int) round($subtotal * ($discountPercentage / 100));
        $total = $subtotal - $discountAmount;

        return [
            'order_number' => Order::generateOrderNumber(),
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('08##########'),
            'customer_address' => fake()->address(),
            'user_role' => User::ROLE_MITRA,
            'type' => Order::TYPE_READY_STOCK,
            'status' => Order::STATUS_PENDING,
            'subtotal' => $subtotal,
            'discount_percentage' => $discountPercentage,
            'discount_amount' => $discountAmount,
            'total' => $total,
            'dp_amount' => 0,
            'remaining_amount' => $total,
            'notes' => null,
            'admin_notes' => null,
        ];
    }
}
