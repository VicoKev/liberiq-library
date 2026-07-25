<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\KycVerificationStatus;
use App\Models\KycVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KycVerification>
 */
final class KycVerificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => KycVerificationStatus::APPROVED,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => KycVerificationStatus::PENDING,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => KycVerificationStatus::REJECTED,
            'rejection_reason' => fake()->sentence(),
        ]);
    }
}
