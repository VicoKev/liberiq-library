<?php

declare(strict_types=1);

namespace App\Livewire\Calendar;

use App\Enums\ReservationStatus;
use App\Models\Borrowing;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Calendrier', 'header' => 'Calendrier'])]
final class Index extends Component
{
    public int $year;

    public int $month;

    public function mount(): void
    {
        $this->authorize('borrowings.manage');

        $this->year = (int) now()->year;
        $this->month = (int) now()->month;
    }

    public function previousMonth(): void
    {
        $date = CarbonImmutable::create($this->year, $this->month, 1)->subMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function nextMonth(): void
    {
        $date = CarbonImmutable::create($this->year, $this->month, 1)->addMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function goToToday(): void
    {
        $this->year = (int) now()->year;
        $this->month = (int) now()->month;
    }

    public function getMonthLabelProperty(): string
    {
        return mb_convert_case(
            CarbonImmutable::create($this->year, $this->month, 1)->translatedFormat('F Y'),
            MB_CASE_TITLE
        );
    }

    /**
     * @return array<int, array<int, object>>
     */
    public function getWeeksProperty(): array
    {
        $dueCounts = $this->dueBorrowingsByDay();
        $expiringCounts = $this->expiringReservationsByDay();

        $firstOfMonth = CarbonImmutable::create($this->year, $this->month, 1);
        $cursor = $firstOfMonth->startOfWeek(CarbonImmutable::MONDAY);
        $endOfGrid = $firstOfMonth->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $days = [];

        while ($cursor->lessThanOrEqualTo($endOfGrid)) {
            $key = $cursor->format('Y-m-d');

            $days[] = (object) [
                'date' => $cursor,
                'isCurrentMonth' => $cursor->month === $this->month,
                'isToday' => $cursor->isToday(),
                'dueCount' => $dueCounts->get($key, 0),
                'expiringCount' => $expiringCounts->get($key, 0),
            ];

            $cursor = $cursor->addDay();
        }

        return array_chunk($days, 7);
    }

    public function render(): View
    {
        return view('livewire.calendar.index');
    }

    /**
     * @return Collection<string, int>
     */
    private function dueBorrowingsByDay(): Collection
    {
        [$start, $end] = $this->monthBounds();

        return Borrowing::query()
            ->active()
            ->whereBetween('due_at', [$start, $end])
            ->get(['due_at'])
            ->countBy(fn (Borrowing $borrowing) => $borrowing->due_at->format('Y-m-d'));
    }

    /**
     * @return Collection<string, int>
     */
    private function expiringReservationsByDay(): Collection
    {
        [$start, $end] = $this->monthBounds();

        return Reservation::query()
            ->where('status', ReservationStatus::READY)
            ->whereBetween('expires_at', [$start, $end])
            ->get(['expires_at'])
            ->countBy(fn (Reservation $reservation) => $reservation->expires_at->format('Y-m-d'));
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function monthBounds(): array
    {
        $start = CarbonImmutable::create($this->year, $this->month, 1)->startOfMonth();

        return [$start, $start->endOfMonth()];
    }
}
