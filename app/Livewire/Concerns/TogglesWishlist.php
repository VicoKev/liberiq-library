<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Book;
use App\Models\WishlistItem;
use Illuminate\Support\Facades\Auth;

trait TogglesWishlist
{
    public function toggleWishlist(string $bookId): void
    {
        $this->authorize('create', WishlistItem::class);

        $book = Book::query()->findOrFail($bookId);

        $wishlistItem = WishlistItem::query()
            ->where('user_id', Auth::id())
            ->where('book_id', $book->id)
            ->first();

        if ($wishlistItem) {
            $this->authorize('delete', $wishlistItem);
            $wishlistItem->delete();
            $this->dispatch('toast', message: __('Retiré de votre liste de souhaits.'), type: 'success');

            return;
        }

        WishlistItem::query()->create(['user_id' => Auth::id(), 'book_id' => $book->id]);
        $this->dispatch('toast', message: __('Ajouté à votre liste de souhaits.'), type: 'success');
    }
}
