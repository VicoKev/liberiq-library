<?php

declare(strict_types=1);

namespace App\Actions\Circulation;

use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\PenaltyStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Events\BorrowingCreated;
use App\Exceptions\Circulation\BorrowingNotAllowedException;
use App\Models\Borrowing;
use App\Models\Copy;
use App\Models\Reservation;
use App\Models\User;

final class CreateBorrowingAction
{
    public function execute(User $member, Copy $copy, User $staff, ?Reservation $reservation = null): Borrowing
    {
        if ($reservation) {
            if ($reservation->status !== ReservationStatus::READY
                || $reservation->copy_id !== $copy->id
                || $reservation->user_id !== $member->id) {
                throw new BorrowingNotAllowedException(__('Cette réservation ne correspond pas à cet exemplaire ou à ce membre.'));
            }
        } elseif ($copy->status !== CopyStatus::AVAILABLE) {
            throw new BorrowingNotAllowedException(__("Cet exemplaire n'est pas disponible."));
        }

        if ($member->status !== UserStatus::ACTIVE) {
            throw new BorrowingNotAllowedException(__("Ce membre n'est pas autorisé à emprunter."));
        }

        if (! $member->is_kyc_approved) {
            throw new BorrowingNotAllowedException(__("La vérification d'identité de ce membre n'est pas approuvée."));
        }

        $subscription = $member->activeSubscription();

        if (! $subscription) {
            throw new BorrowingNotAllowedException(__("Ce membre n'a pas d'abonnement actif."));
        }

        if ($member->activeBorrowings()->count() >= $subscription->membershipPlan->max_simultaneous_borrowings) {
            throw new BorrowingNotAllowedException(__("Ce membre a atteint son quota d'emprunts simultanés."));
        }

        $unpaidPenalties = (float) $member->penalties()->where('status', PenaltyStatus::PENDING)->sum('amount');

        if ($unpaidPenalties >= (float) config('circulation.penalty.blocking_threshold')) {
            throw new BorrowingNotAllowedException(__('Ce membre a des pénalités impayées supérieures au seuil autorisé.'));
        }

        $copy->update(['status' => CopyStatus::BORROWED]);

        $borrowing = Borrowing::query()->create([
            'user_id' => $member->id,
            'copy_id' => $copy->id,
            'branch_id' => $copy->branch_id,
            'issued_by' => $staff->id,
            'status' => BorrowingStatus::ACTIVE,
            'borrowed_at' => now(),
            'due_at' => now()->addDays((int) config('circulation.loan_duration_days')),
            'is_overdue' => false,
            'extensions_count' => 0,
            'max_extensions' => (int) config('circulation.max_extensions'),
        ]);

        if ($reservation) {
            $reservation->update([
                'status' => ReservationStatus::FULFILLED,
                'fulfilled_at' => now(),
            ]);
        }

        BorrowingCreated::dispatch($borrowing);

        return $borrowing;
    }
}
