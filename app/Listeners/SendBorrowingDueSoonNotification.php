<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\BorrowingDueSoonDetected;
use App\Notifications\BorrowingDueSoonNotification;

final class SendBorrowingDueSoonNotification
{
    public function handle(BorrowingDueSoonDetected $event): void
    {
        $event->borrowing->user->notify(new BorrowingDueSoonNotification($event->borrowing));
    }
}
