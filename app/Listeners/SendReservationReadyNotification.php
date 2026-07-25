<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReservationReady;
use App\Notifications\ReservationReadyNotification;

final class SendReservationReadyNotification
{
    public function handle(ReservationReady $event): void
    {
        $event->reservation->user->notify(new ReservationReadyNotification($event->reservation));
    }
}
