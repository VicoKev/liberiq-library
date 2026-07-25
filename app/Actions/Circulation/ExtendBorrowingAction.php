<?php

declare(strict_types=1);

namespace App\Actions\Circulation;

use App\Enums\BorrowingStatus;
use App\Exceptions\Circulation\BorrowingNotAllowedException;
use App\Models\Borrowing;

final class ExtendBorrowingAction
{
    public function execute(Borrowing $borrowing): Borrowing
    {
        if (! $borrowing->can_extend) {
            throw new BorrowingNotAllowedException(__('Cet emprunt ne peut plus être prolongé.'));
        }

        $borrowing->update([
            'due_at' => $borrowing->due_at->addDays((int) config('circulation.extension_days')),
            'extensions_count' => $borrowing->extensions_count + 1,
            'status' => BorrowingStatus::EXTENDED,
            'due_soon_reminder_sent_at' => null,
        ]);

        return $borrowing;
    }
}
