<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\BorrowingOverdueDetected;
use App\Notifications\BorrowingOverdueNotification;

final class SendBorrowingOverdueNotification
{
    public function handle(BorrowingOverdueDetected $event): void
    {
        $event->borrowing->user->notify(new BorrowingOverdueNotification($event->borrowing));
    }
}
