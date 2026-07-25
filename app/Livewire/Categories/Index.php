<?php

declare(strict_types=1);

namespace App\Livewire\Categories;

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Catégories', 'header' => 'Catégories'])]
final class Index extends Component
{
    use WithPagination;

    public bool $showModal = false;

    public ?string $editingId = null;

    public string $name = '';

    public string $description = '';

    public function mount(): void
    {
        $this->authorize('books.view');
    }

    public function create(): void
    {
        $this->authorize('books.manage');

        $this->reset(['editingId', 'name', 'description']);
        $this->showModal = true;
    }

    public function edit(string $categoryId): void
    {
        $this->authorize('books.manage');

        $category = Category::query()->findOrFail($categoryId);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = (string) $category->description;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('books.manage');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['description'] = $validated['description'] ?: null;
        $validated['slug'] = $this->uniqueSlug($validated['name']);

        if ($this->editingId) {
            Category::query()->findOrFail($this->editingId)->update($validated);
        } else {
            Category::query()->create($validated);
        }

        $this->showModal = false;
        $this->dispatch('toast', message: __('Catégorie enregistrée.'), type: 'success');
    }

    public function delete(string $categoryId): void
    {
        $this->authorize('books.manage');

        Category::query()->findOrFail($categoryId)->delete();
        $this->dispatch('toast', message: __('Catégorie archivée.'), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.categories.index', [
            'categories' => Category::query()->orderBy('name')->paginate(10),
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);

        $exists = Category::query()
            ->where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists();

        return $exists ? $slug.'-'.Str::lower(Str::random(6)) : $slug;
    }
}
