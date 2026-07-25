<?php

declare(strict_types=1);

namespace App\Livewire\Circulation;

use App\Actions\Circulation\CreateBorrowingAction;
use App\Actions\Circulation\ExtendBorrowingAction;
use App\Actions\Circulation\ReturnBorrowingAction;
use App\Actions\Penalties\PayPenaltyAction;
use App\Actions\Penalties\WaivePenaltyAction;
use App\Actions\Reservations\CancelReservationAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\Circulation\BorrowingNotAllowedException;
use App\Exceptions\Penalties\PenaltyAlreadyProcessedException;
use App\Exceptions\Reservations\ReservationNotAllowedException;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\Penalty;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Poste de circulation', 'header' => 'Poste de circulation'])]
final class Desk extends Component
{
    public string $mode = 'borrow';

    public string $memberEmail = '';

    public ?string $memberId = null;

    public string $copyBarcode = '';

    /** @var array<int, string> */
    public array $cartCopyIds = [];

    /** @var array<string, string> */
    public array $cartReservations = [];

    public string $returnBarcode = '';

    public ?string $waivingPenaltyId = null;

    public string $waiveReason = '';

    public string $reserveBookQuery = '';

    public ?string $reserveBranchId = null;

    public function mount(): void
    {
        $this->authorize('create', Borrowing::class);
    }

    public function switchMode(string $mode): void
    {
        $this->mode = $mode;
        $this->reset(['memberEmail', 'memberId', 'copyBarcode', 'cartCopyIds', 'cartReservations', 'returnBarcode']);
        $this->resetErrorBag();
    }

    public function findMember(): void
    {
        $this->validate(['memberEmail' => ['required', 'email']]);

        $member = User::query()->where('email', $this->memberEmail)->first();

        if (! $member) {
            $this->addError('memberEmail', __('Aucun membre trouvé avec cet e-mail.'));

            return;
        }

        $this->memberId = $member->id;
    }

    public function forgetMember(): void
    {
        $this->reset(['memberEmail', 'memberId', 'copyBarcode', 'cartCopyIds', 'cartReservations']);
    }

    public function addToCart(): void
    {
        $this->validate(['copyBarcode' => ['required', 'string']]);

        $copy = Copy::query()->where('barcode', $this->copyBarcode)->first();

        if (! $copy) {
            $this->addError('copyBarcode', __('Aucun exemplaire trouvé avec ce code-barres.'));

            return;
        }

        if (in_array($copy->id, $this->cartCopyIds, true)) {
            $this->addError('copyBarcode', __('Cet exemplaire est déjà dans le panier.'));

            return;
        }

        $member = $this->getMemberProperty();

        if ($copy->status === CopyStatus::RESERVED && $member) {
            $reservation = Reservation::query()
                ->where('copy_id', $copy->id)
                ->where('user_id', $member->id)
                ->ready()
                ->first();

            if ($reservation) {
                $this->cartCopyIds[] = $copy->id;
                $this->cartReservations[$copy->id] = $reservation->id;
                $this->copyBarcode = '';

                return;
            }
        }

        if ($copy->status !== CopyStatus::AVAILABLE) {
            $this->addError('copyBarcode', __("Cet exemplaire n'est pas disponible ({$copy->status->label()})."));

            return;
        }

        $this->cartCopyIds[] = $copy->id;
        $this->copyBarcode = '';
    }

    public function removeFromCart(string $copyId): void
    {
        $this->cartCopyIds = array_values(array_diff($this->cartCopyIds, [$copyId]));
        unset($this->cartReservations[$copyId]);
    }

    public function confirmBorrowings(CreateBorrowingAction $createBorrowing): void
    {
        $member = $this->getMemberProperty();

        if (! $member || $this->cartCopyIds === []) {
            return;
        }

        $staff = Auth::user();
        $errors = [];

        foreach ($this->cartCopyIds as $copyId) {
            $copy = Copy::query()->find($copyId);

            if (! $copy) {
                continue;
            }

            $reservationId = $this->cartReservations[$copyId] ?? null;
            $reservation = $reservationId ? Reservation::query()->find($reservationId) : null;

            try {
                $createBorrowing->execute($member, $copy, $staff, $reservation);
            } catch (BorrowingNotAllowedException $exception) {
                $errors[] = "{$copy->barcode} : {$exception->getMessage()}";
            }
        }

        if ($errors === []) {
            $this->dispatch('toast', message: __('Emprunts enregistrés.'), type: 'success');
            $this->reset(['memberEmail', 'memberId', 'copyBarcode', 'cartCopyIds', 'cartReservations']);
        } else {
            $this->dispatch('toast', message: implode(' ', $errors), type: 'error');
            $this->cartCopyIds = [];
            $this->cartReservations = [];
        }
    }

    public function processReturn(ReturnBorrowingAction $returnBorrowing): void
    {
        $this->validate(['returnBarcode' => ['required', 'string']]);

        $copy = Copy::query()->where('barcode', $this->returnBarcode)->first();

        if (! $copy) {
            $this->addError('returnBarcode', __('Aucun exemplaire trouvé avec ce code-barres.'));

            return;
        }

        $borrowing = Borrowing::query()
            ->where('copy_id', $copy->id)
            ->active()
            ->latest('borrowed_at')
            ->first();

        if (! $borrowing) {
            $this->addError('returnBarcode', __('Aucun emprunt actif pour cet exemplaire.'));

            return;
        }

        $returnBorrowing->execute($borrowing, Auth::user());

        $this->dispatch('toast', message: __('Retour enregistré pour :barcode.', ['barcode' => $copy->barcode]), type: 'success');
        $this->returnBarcode = '';
    }

    public function extendBorrowing(string $borrowingId, ExtendBorrowingAction $extendBorrowing): void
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

    public function payPenalty(string $penaltyId, PayPenaltyAction $payPenalty): void
    {
        $penalty = Penalty::query()->findOrFail($penaltyId);
        $this->authorize('pay', $penalty);

        try {
            $payPenalty->execute($penalty);
            $this->dispatch('toast', message: __('Pénalité encaissée.'), type: 'success');
        } catch (PenaltyAlreadyProcessedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function startWaivingPenalty(string $penaltyId): void
    {
        $this->authorize('waive', Penalty::query()->findOrFail($penaltyId));

        $this->waivingPenaltyId = $penaltyId;
        $this->waiveReason = '';
    }

    public function confirmWaivePenalty(WaivePenaltyAction $waivePenalty): void
    {
        $this->validate(['waiveReason' => ['required', 'string', 'min:3']]);

        $penalty = Penalty::query()->findOrFail($this->waivingPenaltyId);
        $this->authorize('waive', $penalty);

        try {
            $waivePenalty->execute($penalty, Auth::user(), $this->waiveReason);
            $this->dispatch('toast', message: __('Pénalité remise.'), type: 'success');
            $this->reset(['waivingPenaltyId', 'waiveReason']);
        } catch (PenaltyAlreadyProcessedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function cancelReservation(string $reservationId, CancelReservationAction $cancelReservation): void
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

    public function reserveBook(string $bookId, CreateReservationAction $createReservation): void
    {
        $member = $this->getMemberProperty();

        $this->validate(['reserveBranchId' => ['required', 'uuid', 'exists:branches,id']]);

        if (! $member) {
            return;
        }

        $book = Book::query()->findOrFail($bookId);
        $branch = Branch::query()->findOrFail($this->reserveBranchId);

        try {
            $createReservation->execute($member, $book, $branch);
            $this->dispatch('toast', message: __('Réservation créée.'), type: 'success');
            $this->reset(['reserveBookQuery']);
        } catch (ReservationNotAllowedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    /**
     * @return EloquentCollection<int, Branch>
     */
    public function getBranchesProperty(): EloquentCollection
    {
        return Branch::query()->active()->orderBy('name')->get();
    }

    /**
     * @return EloquentCollection<int, Book>
     */
    public function getReserveBookResultsProperty(): EloquentCollection
    {
        if (mb_strlen($this->reserveBookQuery) < 2) {
            return new EloquentCollection;
        }

        return Book::query()->search($this->reserveBookQuery)->limit(5)->get();
    }

    public function getMemberProperty(): ?User
    {
        if (! $this->memberId) {
            return null;
        }

        return User::query()->with('kycVerification')->find($this->memberId);
    }

    /**
     * @return EloquentCollection<int, Borrowing>
     */
    public function getMemberActiveBorrowingsProperty(): EloquentCollection
    {
        $member = $this->getMemberProperty();

        if (! $member) {
            return new EloquentCollection;
        }

        return $member->activeBorrowings()->with('copy.book')->get();
    }

    /**
     * @return EloquentCollection<int, Penalty>
     */
    public function getMemberPenaltiesProperty(): EloquentCollection
    {
        $member = $this->getMemberProperty();

        if (! $member) {
            return new EloquentCollection;
        }

        return $member->penalties()->pending()->get();
    }

    /**
     * @return EloquentCollection<int, Reservation>
     */
    public function getMemberReservationsProperty(): EloquentCollection
    {
        $member = $this->getMemberProperty();

        if (! $member) {
            return new EloquentCollection;
        }

        return $member->reservations()
            ->whereIn('status', [ReservationStatus::PENDING, ReservationStatus::READY])
            ->with('book')
            ->get();
    }

    /**
     * @return EloquentCollection<int, Copy>
     */
    public function getCartCopiesProperty(): EloquentCollection
    {
        if ($this->cartCopyIds === []) {
            return new EloquentCollection;
        }

        return Copy::query()->with('book')->whereIn('id', $this->cartCopyIds)->get();
    }

    public function render(): View
    {
        return view('livewire.circulation.desk');
    }
}
