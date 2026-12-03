<?php

namespace Database\Factories;

use App\Enums\LocationType;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city().' Store',
            'code' => fake()->unique()->bothify('??#'),
            'type' => LocationType::Shop,
        ];
    }

    public function warehouse(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => fake()->unique()->city().' Warehouse',
            'type' => LocationType::Warehouse,
        ]);
    }
}
