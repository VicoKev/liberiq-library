<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\BorrowingStatus;
use App\Events\BorrowingOverdueDetected;
use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class DetectOverdueBorrowingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Borrowing::query()
            ->whereIn('status', [BorrowingStatus::ACTIVE, BorrowingStatus::EXTENDED])
            ->where('due_at', '<', now())
            ->where('is_overdue', false)
            ->each(function (Borrowing $borrowing) {
                $borrowing->update([
                    'status' => BorrowingStatus::OVERDUE,
                    'is_overdue' => true,
                ]);

                BorrowingOverdueDetected::dispatch($borrowing);
            });
    }

    public function failed(?Throwable $exception): void
    {
        report($exception);
    }
}
