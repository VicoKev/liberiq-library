<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Exceptions\Reservations\ReservationNotAllowedException;
use App\Models\Book;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\Reservation;
use App\Models\User;

final class CreateReservationAction
{
    public function __construct(private readonly PromotePendingReservationAction $promotePendingReservation) {}

    public function execute(User $member, Book $book, Branch $branch): Reservation
    {
        if ($member->status !== UserStatus::ACTIVE) {
            throw new ReservationNotAllowedException(__("Ce membre n'est pas autorisé à réserver."));
        }

        if (! $member->is_kyc_approved) {
            throw new ReservationNotAllowedException(__("La vérification d'identité de ce membre n'est pas approuvée."));
        }

        $hasActiveReservation = Reservation::query()
            ->where('user_id', $member->id)
            ->where('book_id', $book->id)
            ->whereIn('status', [ReservationStatus::PENDING, ReservationStatus::READY])
            ->exists();

        if ($hasActiveReservation) {
            throw new ReservationNotAllowedException(__('Ce membre a déjà une réservation active pour cet ouvrage.'));
        }

        $reservation = Reservation::query()->create([
            'user_id' => $member->id,
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'status' => ReservationStatus::PENDING,
            'requested_at' => now(),
        ]);

        $availableCopy = Copy::query()
            ->where('book_id', $book->id)
            ->where('branch_id', $branch->id)
            ->available()
            ->first();

        if ($availableCopy) {
            $this->promotePendingReservation->execute($availableCopy);
        }

        return $reservation->fresh();
    }
}
