<?php

declare(strict_types=1);

namespace App\Livewire\Authors;

use App\Models\Author;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Auteurs', 'header' => 'Auteurs'])]
final class Index extends Component
{
    use WithPagination;

    public bool $showModal = false;

    public ?string $editingId = null;

    public string $first_name = '';

    public string $last_name = '';

    public string $bio = '';

    public string $birth_date = '';

    public string $nationality = '';

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('books.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('books.manage');

        $this->reset(['editingId', 'first_name', 'last_name', 'bio', 'birth_date', 'nationality']);
        $this->showModal = true;
    }

    public function edit(string $authorId): void
    {
        $this->authorize('books.manage');

        $author = Author::query()->findOrFail($authorId);

        $this->editingId = $author->id;
        $this->first_name = $author->first_name;
        $this->last_name = $author->last_name;
        $this->bio = (string) $author->bio;
        $this->birth_date = (string) $author->birth_date?->format('Y-m-d');
        $this->nationality = (string) $author->nationality;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('books.manage');

        $validated = $this->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'birth_date' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['birth_date'] = $validated['birth_date'] ?: null;
        $validated['bio'] = $validated['bio'] ?: null;
        $validated['nationality'] = $validated['nationality'] ?: null;
        $validated['slug'] = $this->uniqueSlug($validated['first_name'], $validated['last_name']);

        if ($this->editingId) {
            Author::query()->findOrFail($this->editingId)->update($validated);
        } else {
            Author::query()->create($validated);
        }

        $this->showModal = false;
        $this->dispatch('toast', message: __('Auteur enregistré.'), type: 'success');
    }

    public function delete(string $authorId): void
    {
        $this->authorize('books.manage');

        Author::query()->findOrFail($authorId)->delete();
        $this->dispatch('toast', message: __('Auteur archivé.'), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.authors.index', [
            'authors' => $this->authors(),
        ]);
    }

    private function uniqueSlug(string $firstName, string $lastName): string
    {
        $slug = Str::slug("{$firstName}-{$lastName}");

        $exists = Author::query()
            ->where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists();

        return $exists ? $slug.'-'.Str::lower(Str::random(6)) : $slug;
    }

    private function authors(): LengthAwarePaginator
    {
        return Author::query()
            ->when($this->search, fn ($query) => $query->search($this->search))
            ->orderBy('last_name')
            ->paginate(10);
    }
}
