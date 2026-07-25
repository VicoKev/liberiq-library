<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PenaltyApplied;
use App\Notifications\PenaltyAppliedNotification;

final class SendPenaltyAppliedNotification
{
    public function handle(PenaltyApplied $event): void
    {
        $event->penalty->user->notify(new PenaltyAppliedNotification($event->penalty));
    }
}
