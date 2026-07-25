<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\BorrowingStatus;
use App\Events\BorrowingDueSoonDetected;
use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class SendDueSoonRemindersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $reminderDate = now()->addDays((int) config('circulation.due_soon_reminder_days'))->toDateString();

        Borrowing::query()
            ->whereIn('status', [BorrowingStatus::ACTIVE, BorrowingStatus::EXTENDED])
            ->whereNull('due_soon_reminder_sent_at')
            ->whereDate('due_at', $reminderDate)
            ->each(function (Borrowing $borrowing) {
                $borrowing->update(['due_soon_reminder_sent_at' => now()]);

                BorrowingDueSoonDetected::dispatch($borrowing);
            });
    }

    public function failed(?Throwable $exception): void
    {
        report($exception);
    }
}
