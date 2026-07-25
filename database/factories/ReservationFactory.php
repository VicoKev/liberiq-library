<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\Branch;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
final class ReservationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'branch_id' => Branch::factory(),
            'status' => ReservationStatus::PENDING,
            'requested_at' => now(),
        ];
    }

    public function ready(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReservationStatus::READY,
            'ready_at' => now(),
            'expires_at' => now()->addDays((int) config('circulation.reservation_hold_days')),
        ]);
    }
}
