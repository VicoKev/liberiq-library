<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\Reservations\ReservationNotAllowedException;
use App\Models\Reservation;

final class CancelReservationAction
{
    public function execute(Reservation $reservation): Reservation
    {
        if (in_array($reservation->status, [ReservationStatus::FULFILLED, ReservationStatus::EXPIRED, ReservationStatus::CANCELLED], true)) {
            throw new ReservationNotAllowedException(__('Cette réservation ne peut plus être annulée.'));
        }

        $heldCopy = $reservation->copy;

        $reservation->update(['status' => ReservationStatus::CANCELLED]);

        // Releasing the copy back to AVAILABLE triggers CopyObserver, which
        // automatically promotes the next pending reservation, if any.
        if ($heldCopy && $heldCopy->status === CopyStatus::RESERVED) {
            $heldCopy->update(['status' => CopyStatus::AVAILABLE]);
        }

        return $reservation;
    }
}
