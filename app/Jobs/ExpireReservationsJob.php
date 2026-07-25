<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Events\ReservationExpired;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class ExpireReservationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Reservation::query()
            ->ready()
            ->where('expires_at', '<', now())
            ->with('copy')
            ->each(function (Reservation $reservation) {
                $reservation->update(['status' => ReservationStatus::EXPIRED]);

                // Releasing the copy back to AVAILABLE triggers CopyObserver,
                // which automatically promotes the next pending reservation.
                $reservation->copy?->update(['status' => CopyStatus::AVAILABLE]);

                ReservationExpired::dispatch($reservation);
            });
    }

    public function failed(?Throwable $exception): void
    {
        report($exception);
    }
}
