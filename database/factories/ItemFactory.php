<?php

namespace Database\Factories;

use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->bothify('SKU-####'),
            'name' => ucfirst(fake()->words(3, true)),
            'unit' => fake()->randomElement(['pcs', 'kg', 'L']),
            'reorder_level' => '10.000',
        ];
    }
}
