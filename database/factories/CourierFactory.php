<?php

namespace Database\Factories;

use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('08##########'),
            'email' => fake()->unique()->safeEmail(),
            'vehicle_type' => fake()->randomElement(Courier::VEHICLE_TYPES),
            'license_plate' => strtoupper(fake()->bothify('L ####??')),
            'city' => fake()->city(),
            'level' => fake()->numberBetween(1, 5),
            'is_active' => true,
        ];
    }
}
