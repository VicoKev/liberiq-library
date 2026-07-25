<?php

declare(strict_types=1);

namespace App\Livewire\Borrowings;

use App\Actions\Circulation\ExtendBorrowingAction;
use App\Exceptions\Circulation\BorrowingNotAllowedException;
use App\Models\Borrowing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Mes emprunts', 'header' => 'Mes emprunts'])]
final class Mine extends Component
{
    use WithPagination;

    public string $statusFilter = 'all';

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function renew(string $borrowingId, ExtendBorrowingAction $extendBorrowing): void
    {
        $borrowing = Borrowing::query()->findOrFail($borrowingId);
        $this->authorize('extend', $borrowing);

        try {
            $extendBorrowing->execute($borrowing);
            $this->dispatch('toast', message: __('Emprunt prolongé.'), type: 'success');
        } catch (BorrowingNotAllowedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.borrowings.mine', [
            'borrowings' => $this->borrowings(),
        ]);
    }

    private function borrowings(): LengthAwarePaginator
    {
        return Auth::user()->borrowings()
            ->with('copy.book')
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            ->latest('borrowed_at')
            ->paginate(10);
    }
}
