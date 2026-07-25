<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\Branch;
use App\Models\Copy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Copy>
 */
final class CopyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'branch_id' => Branch::factory(),
            'barcode' => fake()->unique()->numerify('CP-########'),
            'status' => CopyStatus::AVAILABLE,
            'condition' => fake()->randomElement(['new', 'good', 'worn', 'damaged']),
            'acquired_at' => fake()->dateTimeBetween('-5 years'),
            'acquisition_cost' => fake()->randomFloat(2, 5, 60),
        ];
    }

    public function inRepair(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CopyStatus::IN_REPAIR,
        ]);
    }

    public function lost(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CopyStatus::LOST,
        ]);
    }
}
