<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Shelf;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shelf>
 */
final class ShelfFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'name' => 'Shelf '.fake()->bothify('??-##'),
            'code' => fake()->bothify('S-###'),
            'section' => fake()->randomElement(['Fiction', 'Non-fiction', 'Jeunesse', 'Références']),
        ];
    }
}
