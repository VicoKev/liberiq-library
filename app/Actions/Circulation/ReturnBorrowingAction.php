<?php

declare(strict_types=1);

namespace App\Actions\Circulation;

use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\PenaltyStatus;
use App\Enums\PenaltyType;
use App\Events\BorrowingReturned;
use App\Events\PenaltyApplied;
use App\Exceptions\Circulation\BorrowingNotAllowedException;
use App\Models\Borrowing;
use App\Models\Branch;
use App\Models\Penalty;
use App\Models\User;

final class ReturnBorrowingAction
{
    public function execute(Borrowing $borrowing, User $staff, ?Branch $returnBranch = null): Borrowing
    {
        if ($borrowing->status === BorrowingStatus::RETURNED) {
            throw new BorrowingNotAllowedException(__('Cet emprunt a déjà été retourné.'));
        }

        $dueAt = $borrowing->due_at;
        $returnedAt = now();

        $borrowing->update([
            'status' => BorrowingStatus::RETURNED,
            'returned_at' => $returnedAt,
            'returned_by' => $staff->id,
            'returned_branch_id' => $returnBranch?->id,
            'is_overdue' => false,
        ]);

        $borrowing->copy->update(['status' => CopyStatus::AVAILABLE]);

        if ($returnedAt->isAfter($dueAt)) {
            $this->applyLatePenalty($borrowing, (int) $dueAt->diffInDays($returnedAt));
        }

        BorrowingReturned::dispatch($borrowing);

        return $borrowing;
    }

    private function applyLatePenalty(Borrowing $borrowing, int $daysLate): void
    {
        $amount = min(
            $daysLate * (float) config('circulation.penalty.per_day_late'),
            (float) config('circulation.penalty.cap_per_copy'),
        );

        $penalty = Penalty::query()->create([
            'user_id' => $borrowing->user_id,
            'borrowing_id' => $borrowing->id,
            'copy_id' => $borrowing->copy_id,
            'type' => PenaltyType::LATE_RETURN,
            'amount' => $amount,
            'status' => PenaltyStatus::PENDING,
        ]);

        PenaltyApplied::dispatch($penalty);
    }
}
