<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BorrowingStatus;
use App\Models\Borrowing;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Borrowing>
 */
final class BorrowingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'copy_id' => Copy::factory(),
            'branch_id' => Branch::factory(),
            'issued_by' => User::factory(),
            'status' => BorrowingStatus::ACTIVE,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(21),
            'extensions_count' => 0,
            'max_extensions' => 2,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BorrowingStatus::RETURNED,
            'returned_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BorrowingStatus::OVERDUE,
            'due_at' => now()->subDays(5),
            'is_overdue' => true,
        ]);
    }
}
