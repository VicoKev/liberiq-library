<?php

declare(strict_types=1);

namespace App\Livewire\Wishlist;

use App\Livewire\Concerns\TogglesWishlist;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Ma liste de souhaits', 'header' => 'Ma liste de souhaits'])]
final class Index extends Component
{
    use TogglesWishlist, WithPagination;

    public function render(): View
    {
        return view('livewire.wishlist.index', [
            'wishlistItems' => $this->wishlistItems(),
        ]);
    }

    private function wishlistItems(): LengthAwarePaginator
    {
        return Auth::user()->wishlistItems()
            ->with('book.author')
            ->latest()
            ->paginate(12);
    }
}
