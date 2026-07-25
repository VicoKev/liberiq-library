<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Author>
 */
final class AuthorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'slug' => Str::slug("{$firstName}-{$lastName}-".fake()->unique()->numberBetween(1, 999999)),
            'bio' => fake()->paragraph(),
            'birth_date' => fake()->date(),
            'nationality' => fake()->country(),
        ];
    }
}
