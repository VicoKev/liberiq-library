<?php

declare(strict_types=1);

namespace App\Livewire\Books;

use App\Actions\Books\ExportBooksToCsvAction;
use App\Livewire\Concerns\TogglesWishlist;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Collection as BookCollection;
use App\Models\Publisher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app', ['title' => 'Ouvrages', 'header' => 'Ouvrages'])]
final class Index extends Component
{
    use TogglesWishlist, WithPagination;

    public bool $showModal = false;

    public ?string $editingId = null;

    public string $author_id = '';

    public string $category_id = '';

    public ?string $publisher_id = null;

    public ?string $collection_id = null;

    public ?int $collection_number = null;

    public string $title = '';

    public string $isbn = '';

    public string $description = '';

    public ?int $publication_year = null;

    public string $language = 'fr';

    public string $search = '';

    public string $categoryFilter = '';

    public string $languageFilter = '';

    public string $availabilityFilter = 'all';

    public function mount(): void
    {
        $this->authorize('books.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedLanguageFilter(): void
    {
        $this->resetPage();
    }

    public function updatedAvailabilityFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('books.manage');

        $this->reset([
            'editingId', 'author_id', 'category_id', 'publisher_id', 'collection_id',
            'collection_number', 'title', 'isbn', 'description', 'publication_year',
        ]);
        $this->language = 'fr';
        $this->showModal = true;
    }

    public function edit(string $bookId): void
    {
        $this->authorize('books.manage');

        $book = Book::query()->findOrFail($bookId);

        $this->editingId = $book->id;
        $this->author_id = $book->author_id;
        $this->category_id = $book->category_id;
        $this->publisher_id = $book->publisher_id;
        $this->collection_id = $book->collection_id;
        $this->collection_number = $book->collection_number;
        $this->title = $book->title;
        $this->isbn = (string) $book->isbn;
        $this->description = (string) $book->description;
        $this->publication_year = $book->publication_year;
        $this->language = $book->language;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('books.manage');

        $validated = $this->validate([
            'author_id' => ['required', 'uuid', 'exists:authors,id'],
            'category_id' => ['required', 'uuid', 'exists:categories,id'],
            'publisher_id' => ['nullable', 'uuid', 'exists:publishers,id'],
            'collection_id' => ['nullable', 'uuid', 'exists:collections,id'],
            'collection_number' => ['nullable', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:32'],
            'description' => ['nullable', 'string'],
            'publication_year' => ['nullable', 'integer', 'min:1000', 'max:'.(int) date('Y')],
            'language' => ['required', 'string', 'max:10'],
        ]);

        $validated['publisher_id'] = $validated['publisher_id'] ?: null;
        $validated['collection_id'] = $validated['collection_id'] ?: null;
        $validated['isbn'] = $validated['isbn'] ?: null;
        $validated['description'] = $validated['description'] ?: null;
        $validated['slug'] = $this->uniqueSlug($validated['title']);

        if ($this->editingId) {
            Book::query()->findOrFail($this->editingId)->update($validated);
        } else {
            Book::query()->create($validated);
        }

        $this->showModal = false;
        $this->dispatch('toast', message: __('Ouvrage enregistré.'), type: 'success');
    }

    public function delete(string $bookId): void
    {
        $book = Book::query()->findOrFail($bookId);
        $this->authorize('delete', $book);

        $book->delete();
        $this->dispatch('toast', message: __('Ouvrage archivé.'), type: 'success');
    }

    public function exportCsv(ExportBooksToCsvAction $exportBooksToCsv): StreamedResponse
    {
        $this->authorize('books.view');

        return $exportBooksToCsv->execute($this->applyFilters(Book::query()));
    }

    /**
     * @return EloquentCollection<int, Author>
     */
    public function getAuthorsProperty(): EloquentCollection
    {
        return Author::query()->orderBy('last_name')->get();
    }

    /**
     * @return EloquentCollection<int, Category>
     */
    public function getCategoriesProperty(): EloquentCollection
    {
        return Category::query()->orderBy('name')->get();
    }

    /**
     * @return EloquentCollection<int, Publisher>
     */
    public function getPublishersProperty(): EloquentCollection
    {
        return Publisher::query()->orderBy('name')->get();
    }

    /**
     * @return EloquentCollection<int, BookCollection>
     */
    public function getCollectionsProperty(): EloquentCollection
    {
        return BookCollection::query()->orderBy('name')->get();
    }

    /**
     * @return array<int, string>
     */
    public function getLanguagesProperty(): array
    {
        return Book::query()
            ->select('language')
            ->distinct()
            ->orderBy('language')
            ->pluck('language')
            ->all();
    }

    public function render(): View
    {
        return view('livewire.books.index', [
            'books' => $this->books(),
        ]);
    }

    private function books(): LengthAwarePaginator
    {
        $query = Book::query()
            ->with(['author', 'category'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->withExists(['wishlistItems as is_wishlisted' => fn (Builder $query) => $query->where('user_id', Auth::id())]);

        return $this->applyFilters($query)->latest()->paginate(12);
    }

    /**
     * @param  Builder<Book>  $query
     * @return Builder<Book>
     */
    private function applyFilters(Builder $query): Builder
    {
        return $query
            ->when($this->search, fn ($q) => $q->search($this->search))
            ->when($this->categoryFilter, fn ($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->languageFilter, fn ($q) => $q->where('language', $this->languageFilter))
            ->when($this->availabilityFilter === 'available', fn ($q) => $q->available())
            ->when($this->availabilityFilter === 'unavailable', fn ($q) => $q->where('available_copies', 0));
    }

    private function uniqueSlug(string $title): string
    {
        $slug = Str::slug($title);

        $exists = Book::query()
            ->where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists();

        return $exists ? $slug.'-'.Str::lower(Str::random(6)) : $slug;
    }
}
