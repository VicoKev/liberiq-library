<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReservationExpired;
use App\Notifications\ReservationExpiredNotification;

final class SendReservationExpiredNotification
{
    public function handle(ReservationExpired $event): void
    {
        $event->reservation->user->notify(new ReservationExpiredNotification($event->reservation));
    }
}
