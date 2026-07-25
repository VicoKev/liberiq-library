<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PenaltyStatus;
use App\Enums\PenaltyType;
use App\Models\Penalty;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penalty>
 */
final class PenaltyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => PenaltyType::LATE_RETURN,
            'amount' => fake()->randomElement([300, 600, 900, 1500]),
            'status' => PenaltyStatus::PENDING,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PenaltyStatus::PAID,
            'paid_at' => now(),
        ]);
    }

    public function waived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PenaltyStatus::WAIVED,
            'waived_at' => now(),
            'waived_reason' => fake()->sentence(),
        ]);
    }
}
