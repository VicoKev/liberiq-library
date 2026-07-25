<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Reservations\PromotePendingReservationAction;
use App\Events\CopyBecameAvailable;

final class PromotePendingReservationListener
{
    public function __construct(private readonly PromotePendingReservationAction $promotePendingReservation) {}

    public function handle(CopyBecameAvailable $event): void
    {
        $this->promotePendingReservation->execute($event->copy);
    }
}
