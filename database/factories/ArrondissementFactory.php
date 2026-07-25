<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Arrondissement;
use App\Models\Commune;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Arrondissement>
 */
final class ArrondissementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'commune_id' => Commune::factory(),
        ];
    }
}
