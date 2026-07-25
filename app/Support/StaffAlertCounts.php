<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Models\Borrowing;
use App\Models\KycVerification;
use App\Models\Reservation;

final class StaffAlertCounts
{
    public static function overdueBorrowings(): int
    {
        return Borrowing::query()->where('status', BorrowingStatus::OVERDUE)->count();
    }

    public static function readyReservations(): int
    {
        return Reservation::query()->where('status', ReservationStatus::READY)->count();
    }

    public static function pendingKyc(): int
    {
        return KycVerification::query()->pending()->count();
    }
}
