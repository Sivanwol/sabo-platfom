<?php

namespace Database\Factories;

use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleType>
 */
class VehicleTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name_he' => fake()->unique()->words(2, true),
            'name_en' => fake()->words(2, true),
        ];
    }
}
