<?php

namespace Database\Factories;

use App\Models\LicenseType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LicenseType>
 */
class LicenseTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->randomElement(['none', 'a', 'b', 'c']).'-'.fake()->unique()->numerify('##'),
            'name_he' => fake()->unique()->words(2, true),
            'name_en' => fake()->words(2, true),
        ];
    }
}
