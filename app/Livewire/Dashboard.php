<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Models\Borrowing;
use App\Models\KycVerification;
use App\Models\Penalty;
use App\Models\Reservation;
use App\Support\StaffAlertCounts;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Tableau de bord', 'header' => 'Tableau de bord'])]
final class Dashboard extends Component
{
    public function getIsStaffProperty(): bool
    {
        return Auth::user()->can('borrowings.manage');
    }

    public function getActiveBorrowingsCountProperty(): int
    {
        return Borrowing::query()->active()->count();
    }

    public function getOverdueBorrowingsCountProperty(): int
    {
        return StaffAlertCounts::overdueBorrowings();
    }

    public function getReadyReservationsCountProperty(): int
    {
        return StaffAlertCounts::readyReservations();
    }

    public function getPendingKycCountProperty(): int
    {
        if (! Auth::user()->can('kyc.review')) {
            return 0;
        }

        return StaffAlertCounts::pendingKyc();
    }

    public function getUnpaidPenaltiesTotalProperty(): float
    {
        if (! Auth::user()->can('penalties.manage')) {
            return 0.0;
        }

        return (float) Penalty::query()->pending()->sum('amount');
    }

    /**
     * @return EloquentCollection<int, Borrowing>
     */
    public function getBorrowingsDueTodayProperty(): EloquentCollection
    {
        return Borrowing::query()
            ->whereIn('status', [BorrowingStatus::ACTIVE, BorrowingStatus::EXTENDED])
            ->whereDate('due_at', today())
            ->with(['user', 'copy.book'])
            ->orderBy('due_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return EloquentCollection<int, Borrowing>
     */
    public function getOverdueBorrowingsListProperty(): EloquentCollection
    {
        return Borrowing::query()
            ->where('status', BorrowingStatus::OVERDUE)
            ->with(['user', 'copy.book'])
            ->orderBy('due_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return EloquentCollection<int, Reservation>
     */
    public function getReservationsExpiringTodayProperty(): EloquentCollection
    {
        return Reservation::query()
            ->where('status', ReservationStatus::READY)
            ->whereDate('expires_at', today())
            ->with(['user', 'book'])
            ->orderBy('expires_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return EloquentCollection<int, KycVerification>
     */
    public function getPendingKycListProperty(): EloquentCollection
    {
        if (! Auth::user()->can('kyc.review')) {
            return new EloquentCollection;
        }

        return KycVerification::query()
            ->pending()
            ->with('user')
            ->oldest()
            ->limit(5)
            ->get();
    }

    /**
     * @return EloquentCollection<int, Borrowing>
     */
    public function getMyActiveBorrowingsProperty(): EloquentCollection
    {
        return Auth::user()->activeBorrowings()->with('copy.book')->orderBy('due_at')->get();
    }

    /**
     * @return EloquentCollection<int, Reservation>
     */
    public function getMyReservationsProperty(): EloquentCollection
    {
        return Auth::user()->reservations()
            ->whereIn('status', [ReservationStatus::PENDING, ReservationStatus::READY])
            ->with('book')
            ->get();
    }

    public function getMyUnpaidPenaltiesTotalProperty(): float
    {
        return (float) Auth::user()->unpaidPenaltiesTotal();
    }

    public function render(): View
    {
        return view('livewire.dashboard');
    }
}
