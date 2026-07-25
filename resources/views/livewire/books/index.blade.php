<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <div class="w-full max-w-xs">
            <x-ui.input wire:model.live.debounce.300ms="search" id="search" type="search" placeholder="{{ __('Rechercher un ouvrage…') }}" aria-label="{{ __('Rechercher un ouvrage') }}" />
        </div>

        <div class="flex shrink-0 gap-2">
            <x-ui.button variant="secondary" wire:click="exportCsv">{{ __('Exporter CSV') }}</x-ui.button>

            @can('books.manage')
                <x-ui.button variant="secondary" :href="route('books.import')">{{ __('Importer CSV') }}</x-ui.button>
                <x-ui.button variant="primary" wire:click="create">{{ __('Ajouter un ouvrage') }}</x-ui.button>
            @endcan
        </div>
    </div>

    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-ui.select wire:model.live="categoryFilter" id="categoryFilter" aria-label="{{ __('Filtrer par catégorie') }}">
            <option value="">{{ __('Toutes les catégories') }}</option>
            @foreach ($this->categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select wire:model.live="languageFilter" id="languageFilter" aria-label="{{ __('Filtrer par langue') }}">
            <option value="">{{ __('Toutes les langues') }}</option>
            @foreach ($this->languages as $language)
                <option value="{{ $language }}">{{ strtoupper($language) }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select wire:model.live="availabilityFilter" id="availabilityFilter" aria-label="{{ __('Filtrer par disponibilité') }}">
            <option value="all">{{ __('Toute disponibilité') }}</option>
            <option value="available">{{ __('Disponible') }}</option>
            <option value="unavailable">{{ __('Indisponible') }}</option>
        </x-ui.select>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($books as $book)
            <div wire:key="book-{{ $book->id }}" class="flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <div class="relative aspect-2/3 w-full overflow-hidden bg-gray-100 dark:bg-gray-800">
                    <a href="{{ route('books.show', $book) }}" class="block h-full w-full">
                        <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" class="h-full w-full object-cover" />
                    </a>
                    <x-ui.wishlist-button :book-id="$book->id" :wishlisted="(bool) $book->is_wishlisted" class="absolute top-2 right-2 rounded-full bg-white/90 p-1.5 shadow-sm dark:bg-gray-900/90" />
                </div>
                <div class="flex flex-1 flex-col gap-1 p-3">
                    <a href="{{ route('books.show', $book) }}" class="text-sm font-medium hover:underline">{{ $book->title }}</a>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $book->author->first_name }} {{ $book->author->last_name }}</p>
                    <x-ui.star-rating :rating="$book->reviews_avg_rating" :count="$book->reviews_count" />
                    <div class="mt-1 flex items-center justify-between">
                        <x-ui.badge variant="neutral">{{ $book->category->name }}</x-ui.badge>
                        @if ($book->is_available)
                            <x-ui.badge variant="success">{{ __('Disponible') }}</x-ui.badge>
                        @else
                            <x-ui.badge variant="danger">{{ __('Indisponible') }}</x-ui.badge>
                        @endif
                    </div>
                    @can('books.manage')
                        <div class="mt-2 flex justify-end gap-3 border-t border-gray-100 pt-2 text-xs dark:border-gray-800">
                            <button type="button" wire:click="edit('{{ $book->id }}')" class="text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Modifier') }}</button>
                            <x-ui.confirm wire="delete('{{ $book->id }}')" :message="__('Archiver cet ouvrage ?')" :confirmLabel="__('Archiver')">
                                <button type="button" class="text-danger hover:underline">{{ __('Archiver') }}</button>
                            </x-ui.confirm>
                        </div>
                    @endcan
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-ui.empty-state :title="__('Aucun ouvrage pour le moment.')" />
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $books->links() }}
    </div>

    <x-ui.modal :show="$showModal" wireModel="showModal" :title="$editingId ? __('Modifier l\'ouvrage') : __('Nouvel ouvrage')" maxWidth="2xl">
        <form wire:submit="save" class="space-y-4">
            <x-ui.input wire:model="title" id="title" type="text" :label="__('Titre')" required />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.select wire:model="author_id" id="author_id" :label="__('Auteur')" required>
                    <option value="">{{ __('Sélectionner…') }}</option>
                    @foreach ($this->authors as $author)
                        <option value="{{ $author->id }}">{{ $author->first_name }} {{ $author->last_name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select wire:model="category_id" id="category_id" :label="__('Catégorie')" required>
                    <option value="">{{ __('Sélectionner…') }}</option>
                    @foreach ($this->categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.select wire:model="publisher_id" id="publisher_id" :label="__('Éditeur')">
                    <option value="">{{ __('Aucun') }}</option>
                    @foreach ($this->publishers as $publisher)
                        <option value="{{ $publisher->id }}">{{ $publisher->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input wire:model="isbn" id="isbn" type="text" :label="__('ISBN')" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-ui.select wire:model="collection_id" id="collection_id" :label="__('Collection')">
                    <option value="">{{ __('Aucune') }}</option>
                    @foreach ($this->collections as $collection)
                        <option value="{{ $collection->id }}">{{ $collection->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input wire:model="collection_number" id="collection_number" type="number" min="1" :label="__('N° dans la collection')" />
                <x-ui.input wire:model="publication_year" id="publication_year" type="number" :label="__('Année de publication')" />
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Description') }}</label>
                <textarea wire:model="description" id="description" rows="3" class="block w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 shadow-sm transition focus:outline-none focus:ring-2 dark:bg-gray-800 dark:text-white {{ $errors->has('description') ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-gray-300 focus:border-brand focus:ring-brand/20 dark:border-gray-700' }}"></textarea>
                @error('description') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
