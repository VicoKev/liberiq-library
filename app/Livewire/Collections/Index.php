<?php

declare(strict_types=1);

namespace App\Livewire\Collections;

use App\Models\Collection;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Collections', 'header' => 'Collections'])]
final class Index extends Component
{
    use WithPagination;

    public bool $showModal = false;

    public ?string $editingId = null;

    public string $name = '';

    public string $description = '';

    public ?string $publisher_id = null;

    public function mount(): void
    {
        $this->authorize('books.view');
    }

    public function create(): void
    {
        $this->authorize('books.manage');

        $this->reset(['editingId', 'name', 'description', 'publisher_id']);
        $this->showModal = true;
    }

    public function edit(string $collectionId): void
    {
        $this->authorize('books.manage');

        $collection = Collection::query()->findOrFail($collectionId);

        $this->editingId = $collection->id;
        $this->name = $collection->name;
        $this->description = (string) $collection->description;
        $this->publisher_id = $collection->publisher_id;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('books.manage');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'publisher_id' => ['nullable', 'uuid', 'exists:publishers,id'],
        ]);

        $validated['description'] = $validated['description'] ?: null;
        $validated['publisher_id'] = $validated['publisher_id'] ?: null;
        $validated['slug'] = $this->uniqueSlug($validated['name']);

        if ($this->editingId) {
            Collection::query()->findOrFail($this->editingId)->update($validated);
        } else {
            Collection::query()->create($validated);
        }

        $this->showModal = false;
        $this->dispatch('toast', message: __('Collection enregistrée.'), type: 'success');
    }

    public function delete(string $collectionId): void
    {
        $this->authorize('books.manage');

        Collection::query()->findOrFail($collectionId)->delete();
        $this->dispatch('toast', message: __('Collection archivée.'), type: 'success');
    }

    /**
     * @return EloquentCollection<int, Publisher>
     */
    public function getPublishersProperty(): EloquentCollection
    {
        return Publisher::query()->orderBy('name')->get();
    }

    public function render(): View
    {
        return view('livewire.collections.index', [
            'collections' => Collection::query()->with('publisher')->orderBy('name')->paginate(10),
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);

        $exists = Collection::query()
            ->where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists();

        return $exists ? $slug.'-'.Str::lower(Str::random(6)) : $slug;
    }
}
