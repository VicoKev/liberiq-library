<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Events\ReservationReady;
use App\Models\Copy;
use App\Models\Reservation;

final class PromotePendingReservationAction
{
    public function execute(Copy $copy): ?Reservation
    {
        if ($copy->status !== CopyStatus::AVAILABLE) {
            return null;
        }

        $reservation = Reservation::query()
            ->where('book_id', $copy->book_id)
            ->where('branch_id', $copy->branch_id)
            ->pending()
            ->oldest('requested_at')
            ->first();

        if (! $reservation) {
            return null;
        }

        $copy->update(['status' => CopyStatus::RESERVED]);

        $reservation->update([
            'copy_id' => $copy->id,
            'status' => ReservationStatus::READY,
            'ready_at' => now(),
            'expires_at' => now()->addDays((int) config('circulation.reservation_hold_days')),
        ]);

        ReservationReady::dispatch($reservation);

        return $reservation;
    }
}
