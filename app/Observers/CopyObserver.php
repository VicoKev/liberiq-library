<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\CopyStatus;
use App\Events\CopyBecameAvailable;
use App\Models\Copy;

final class CopyObserver
{
    public function created(Copy $copy): void
    {
        $this->recalculateBookCounts($copy);

        if ($copy->status === CopyStatus::AVAILABLE) {
            CopyBecameAvailable::dispatch($copy);
        }
    }

    public function updated(Copy $copy): void
    {
        $this->recalculateBookCounts($copy);

        if ($copy->wasChanged('status') && $copy->status === CopyStatus::AVAILABLE) {
            CopyBecameAvailable::dispatch($copy);
        }
    }

    public function deleted(Copy $copy): void
    {
        $this->recalculateBookCounts($copy);
    }

    public function restored(Copy $copy): void
    {
        $this->recalculateBookCounts($copy);
    }

    private function recalculateBookCounts(Copy $copy): void
    {
        $book = $copy->book;

        $book->forceFill([
            'total_copies' => $book->copies()->count(),
            'available_copies' => $book->copies()->where('status', CopyStatus::AVAILABLE)->count(),
        ])->save();
    }
}
