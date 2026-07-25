<?php

declare(strict_types=1);

namespace App\Livewire\Books;

use App\Actions\Books\CreateReviewAction;
use App\Actions\Books\TransferCopyAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\Books\CopyTransferNotAllowedException;
use App\Exceptions\Books\ReviewNotAllowedException;
use App\Exceptions\Reservations\ReservationNotAllowedException;
use App\Livewire\Concerns\TogglesWishlist;
use App\Models\Book;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Shelf;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app', ['title' => "Fiche de l'ouvrage"])]
final class Show extends Component
{
    use TogglesWishlist, WithFileUploads;

    public Book $book;

    public $cover = null;

    public bool $showCopyModal = false;

    public ?string $editingCopyId = null;

    public string $branch_id = '';

    public ?string $shelf_id = null;

    public string $barcode = '';

    public string $condition = 'good';

    public string $status = 'available';

    public string $notes = '';

    public string $reserveBranchId = '';

    public int $rating = 5;

    public string $reviewComment = '';

    public bool $showTransferModal = false;

    public ?string $transferringCopyId = null;

    public string $transferBranchId = '';

    public ?string $transferShelfId = null;

    public function mount(Book $book): void
    {
        $this->authorize('view', $book);

        $this->book = $book;
    }

    public function uploadCover(): void
    {
        $this->authorize('update', $this->book);

        $this->validate(['cover' => ['required', 'image', 'max:4096']]);

        $this->book->addMedia($this->cover->getRealPath())
            ->usingFileName($this->cover->getClientOriginalName())
            ->toMediaCollection('cover');

        $this->cover = null;
        $this->dispatch('toast', message: __('Couverture mise à jour.'), type: 'success');
    }

    public function addCopy(): void
    {
        $this->authorize('create', Copy::class);

        $this->reset(['editingCopyId', 'branch_id', 'shelf_id', 'barcode', 'notes']);
        $this->condition = 'good';
        $this->status = CopyStatus::AVAILABLE->value;
        $this->showCopyModal = true;
    }

    public function editCopy(string $copyId): void
    {
        $this->authorize('update', Copy::query()->findOrFail($copyId));

        $copy = Copy::query()->findOrFail($copyId);

        $this->editingCopyId = $copy->id;
        $this->branch_id = $copy->branch_id;
        $this->shelf_id = $copy->shelf_id;
        $this->barcode = $copy->barcode;
        $this->condition = $copy->condition;
        $this->status = $copy->status->value;
        $this->notes = (string) $copy->notes;
        $this->showCopyModal = true;
    }

    public function saveCopy(): void
    {
        $copy = $this->editingCopyId ? Copy::query()->findOrFail($this->editingCopyId) : null;
        $this->authorize($copy ? 'update' : 'create', $copy ?? Copy::class);

        $validated = $this->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'shelf_id' => ['nullable', 'uuid', 'exists:shelves,id'],
            'barcode' => ['required', 'string', 'max:255', Rule::unique('copies', 'barcode')->ignore($copy?->id)],
            'condition' => ['required', 'string', 'in:new,good,worn,damaged'],
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['shelf_id'] = $validated['shelf_id'] ?: null;
        $validated['notes'] = $validated['notes'] ?: null;
        $validated['book_id'] = $this->book->id;

        if ($copy) {
            $copy->update($validated);
        } else {
            Copy::query()->create($validated);
        }

        $this->book->refresh();
        $this->showCopyModal = false;
        $this->dispatch('toast', message: __('Exemplaire enregistré.'), type: 'success');
    }

    public function deleteCopy(string $copyId): void
    {
        $copy = Copy::query()->findOrFail($copyId);
        $this->authorize('delete', $copy);

        $copy->delete();
        $this->book->refresh();
        $this->dispatch('toast', message: __('Exemplaire retiré.'), type: 'success');
    }

    public function transferCopy(string $copyId): void
    {
        $copy = Copy::query()->findOrFail($copyId);
        $this->authorize('transfer', $copy);

        $this->transferringCopyId = $copy->id;
        $this->transferBranchId = '';
        $this->transferShelfId = null;
        $this->showTransferModal = true;
    }

    public function saveTransfer(TransferCopyAction $transferCopy): void
    {
        $copy = Copy::query()->findOrFail($this->transferringCopyId);
        $this->authorize('transfer', $copy);

        $validated = $this->validate([
            'transferBranchId' => ['required', 'uuid', 'exists:branches,id'],
            'transferShelfId' => ['nullable', 'uuid', 'exists:shelves,id'],
        ]);

        $destinationBranch = Branch::query()->findOrFail($validated['transferBranchId']);
        $shelf = $validated['transferShelfId'] ? Shelf::query()->findOrFail($validated['transferShelfId']) : null;

        try {
            $transferCopy->execute($copy, $destinationBranch, $shelf);
            $this->book->refresh();
            $this->showTransferModal = false;
            $this->dispatch('toast', message: __('Exemplaire transféré.'), type: 'success');
        } catch (CopyTransferNotAllowedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function reserve(CreateReservationAction $createReservation): void
    {
        $this->validate(['reserveBranchId' => ['required', 'uuid', 'exists:branches,id']]);

        $branch = Branch::query()->findOrFail($this->reserveBranchId);

        try {
            $createReservation->execute(Auth::user(), $this->book, $branch);
            $this->dispatch('toast', message: __('Réservation créée. Vous serez averti dès que l\'ouvrage est disponible.'), type: 'success');
            $this->reset('reserveBranchId');
        } catch (ReservationNotAllowedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function submitReview(CreateReviewAction $createReview): void
    {
        $this->authorize('create', Review::class);

        $this->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewComment' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $createReview->execute(Auth::user(), $this->book, $this->rating, $this->reviewComment ?: null);
            $this->reset(['rating', 'reviewComment']);
            $this->rating = 5;
            $this->dispatch('toast', message: __('Merci pour votre avis !'), type: 'success');
        } catch (ReviewNotAllowedException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');
        }
    }

    public function deleteReview(string $reviewId): void
    {
        $review = Review::query()->findOrFail($reviewId);
        $this->authorize('delete', $review);

        $review->delete();
        $this->dispatch('toast', message: __('Avis supprimé.'), type: 'success');
    }

    public function getMyReviewProperty(): ?Review
    {
        return $this->book->reviews()->where('user_id', Auth::id())->first();
    }

    public function getCanReviewProperty(): bool
    {
        return $this->book->borrowings()->where('user_id', Auth::id())->exists() && ! $this->getMyReviewProperty();
    }

    public function getIsWishlistedProperty(): bool
    {
        return WishlistItem::query()
            ->where('user_id', Auth::id())
            ->where('book_id', $this->book->id)
            ->exists();
    }

    public function getMyActiveReservationProperty(): ?Reservation
    {
        return Auth::user()->reservations()
            ->where('book_id', $this->book->id)
            ->whereIn('status', [ReservationStatus::PENDING, ReservationStatus::READY])
            ->first();
    }

    /**
     * @return EloquentCollection<int, Branch>
     */
    public function getBranchesProperty(): EloquentCollection
    {
        return Branch::query()->active()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Shelf>
     */
    public function getShelvesProperty(): Collection
    {
        if (! $this->branch_id) {
            return collect();
        }

        return Shelf::query()->where('branch_id', $this->branch_id)->orderBy('name')->get();
    }

    /**
     * @return array<int, CopyStatus>
     */
    public function getCopyStatusesProperty(): array
    {
        return CopyStatus::cases();
    }

    /**
     * @return Collection<int, Shelf>
     */
    public function getTransferShelvesProperty(): Collection
    {
        if (! $this->transferBranchId) {
            return collect();
        }

        return Shelf::query()->where('branch_id', $this->transferBranchId)->orderBy('name')->get();
    }

    /**
     * "Readers who also borrowed this book" — ranks other books by how many distinct members
     * they share with this one, so the recommendation improves as circulation history grows.
     *
     * @return EloquentCollection<int, Book>
     */
    public function getRecommendedBooksProperty(): EloquentCollection
    {
        $bookIds = $this->coBorrowedBookIds();

        if ($bookIds === []) {
            return new EloquentCollection;
        }

        return Book::query()
            ->with('author')
            ->whereIn('id', $bookIds)
            ->get()
            ->sortBy(fn (Book $book) => array_search($book->id, $bookIds, true))
            ->values();
    }

    public function render(): View
    {
        return view('livewire.books.show', [
            'copies' => $this->book->copies()->with(['branch', 'shelf'])->orderBy('barcode')->get(),
            'reviews' => $this->book->reviews()->with('user')->latest()->get(),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function coBorrowedBookIds(): array
    {
        $borrowerIds = DB::table('borrowings')
            ->join('copies', 'copies.id', '=', 'borrowings.copy_id')
            ->where('copies.book_id', $this->book->id)
            ->pluck('borrowings.user_id');

        if ($borrowerIds->isEmpty()) {
            return [];
        }

        return DB::table('borrowings')
            ->join('copies', 'copies.id', '=', 'borrowings.copy_id')
            ->whereIn('borrowings.user_id', $borrowerIds)
            ->where('copies.book_id', '!=', $this->book->id)
            ->select('copies.book_id')
            ->selectRaw('count(distinct borrowings.user_id) as total')
            ->groupBy('copies.book_id')
            ->orderByDesc('total')
            ->limit(6)
            ->pluck('copies.book_id')
            ->all();
    }
}
