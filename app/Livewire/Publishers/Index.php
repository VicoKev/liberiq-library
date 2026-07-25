<?php

declare(strict_types=1);

namespace App\Livewire\Publishers;

use App\Models\Publisher;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Éditeurs', 'header' => 'Éditeurs'])]
final class Index extends Component
{
    use WithPagination;

    public bool $showModal = false;

    public ?string $editingId = null;

    public string $name = '';

    public string $country = '';

    public string $website = '';

    public function mount(): void
    {
        $this->authorize('books.view');
    }

    public function create(): void
    {
        $this->authorize('books.manage');

        $this->reset(['editingId', 'name', 'country', 'website']);
        $this->showModal = true;
    }

    public function edit(string $publisherId): void
    {
        $this->authorize('books.manage');

        $publisher = Publisher::query()->findOrFail($publisherId);

        $this->editingId = $publisher->id;
        $this->name = $publisher->name;
        $this->country = (string) $publisher->country;
        $this->website = (string) $publisher->website;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('books.manage');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
        ]);

        $validated['country'] = $validated['country'] ?: null;
        $validated['website'] = $validated['website'] ?: null;
        $validated['slug'] = $this->uniqueSlug($validated['name']);

        if ($this->editingId) {
            Publisher::query()->findOrFail($this->editingId)->update($validated);
        } else {
            Publisher::query()->create($validated);
        }

        $this->showModal = false;
        $this->dispatch('toast', message: __('Éditeur enregistré.'), type: 'success');
    }

    public function delete(string $publisherId): void
    {
        $this->authorize('books.manage');

        Publisher::query()->findOrFail($publisherId)->delete();
        $this->dispatch('toast', message: __('Éditeur archivé.'), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.publishers.index', [
            'publishers' => Publisher::query()->orderBy('name')->paginate(10),
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);

        $exists = Publisher::query()
            ->where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists();

        return $exists ? $slug.'-'.Str::lower(Str::random(6)) : $slug;
    }
}
