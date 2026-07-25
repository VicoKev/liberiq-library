<?php

declare(strict_types=1);

namespace App\Livewire\Reservations;

use App\Actions\Reservations\CancelReservationAction;
use App\Enums\ReservationStatus;
use App\Exceptions\Reservations\ReservationNotAllowedException;
use App\Models\Reservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Réservations', 'header' => 'Réservations'])]
final class Index extends Component
{
    use WithPagination;

    public string $statusFilter = 'active';

    public function mount(): void
    {
        $this->authorize('viewAny', Reservation::class);
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function cancel(string $reservationId, CancelReservationAction $cancelReservation): void
    {
        $reservation = Reservation::query()->findOrFail($reservationId);
        $this->authorize('cancel', $reservation);

        try {
            $cancelReservation->execute($reservation);
            $this->dispatch('toast', message: __('Réservation annulée.'), type: 'success');
        } catch (ReservationNotAllowedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.reservations.index', [
            'reservations' => $this->reservations(),
        ]);
    }

    private function reservations(): LengthAwarePaginator
    {
        return Reservation::query()
            ->with(['user', 'book', 'branch'])
            ->when($this->statusFilter === 'active', fn ($query) => $query->whereIn('status', [ReservationStatus::PENDING, ReservationStatus::READY]))
            ->when($this->statusFilter !== 'active' && $this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            ->orderBy('requested_at')
            ->paginate(15);
    }
}
