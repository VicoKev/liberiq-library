<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\BorrowingCreated;
use App\Notifications\BorrowingConfirmedNotification;

final class SendBorrowingConfirmedNotification
{
    public function handle(BorrowingCreated $event): void
    {
        $event->borrowing->user->notify(new BorrowingConfirmedNotification($event->borrowing));
    }
}
