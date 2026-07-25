<?php

declare(strict_types=1);

namespace App\Livewire\Search;

use App\Models\Book;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

final class GlobalSearch extends Component
{
    public string $query = '';

    public bool $open = false;

    public function updatedQuery(): void
    {
        $this->open = mb_trim($this->query) !== '';
    }

    public function close(): void
    {
        $this->open = false;
    }

    /**
     * @return Collection<int, Book>
     */
    public function getResultsProperty(): Collection
    {
        if (! Auth::user()->can('books.view') || mb_trim($this->query) === '') {
            return new Collection;
        }

        return Book::query()
            ->search($this->query)
            ->with('author')
            ->limit(6)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.search.global-search');
    }
}
