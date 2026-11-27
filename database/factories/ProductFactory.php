<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'base_price' => fake()->numberBetween(50000, 500000),
            'weight_grams' => fake()->numberBetween(100, 500),
            'type' => Product::TYPE_READY_STOCK,
            'is_active' => true,
            'pre_order_close_at' => null,
            'minimum_dp_percentage' => 50,
        ];
    }
}
