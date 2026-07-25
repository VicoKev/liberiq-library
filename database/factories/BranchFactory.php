<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Quartier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
final class BranchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->city().' Library',
            'code' => fake()->unique()->bothify('BR-###'),
            'address' => fake()->streetAddress(),
            'quartier_id' => Quartier::factory(),
            'latitude' => fake()->latitude(6.2, 12.4),
            'longitude' => fake()->longitude(0.8, 3.8),
            'phone' => fake()->numerify('##########'),
            'email' => fake()->unique()->companyEmail(),
            'is_active' => true,
        ];
    }
}
