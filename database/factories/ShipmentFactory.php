<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'recipient_name' => fake()->name(),
            'phone' => fake()->numerify('08##########'),
            'full_address' => fake()->address(),
            'tracking_number' => null,
            'tracking_proof' => null,
            'status' => Shipment::STATUS_PENDING,
            'shipped_at' => null,
        ];
    }

    /**
     * Pengiriman yang sudah diserahkan ke kurir beserta bukti resinya.
     */
    public function shipped(): static
    {
        return $this->state(fn () => [
            'tracking_number' => fake()->numerify('JNE##########'),
            'status' => Shipment::STATUS_SHIPPED,
            'shipped_at' => now(),
        ]);
    }
}
