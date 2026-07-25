<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Arrondissement;
use App\Models\Quartier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quartier>
 */
final class QuartierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'arrondissement_id' => Arrondissement::factory(),
        ];
    }
}
