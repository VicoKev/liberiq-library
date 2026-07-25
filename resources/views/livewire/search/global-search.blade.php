<div x-data x-on:click.outside="$wire.close()" class="relative w-full max-w-sm">
    <div class="relative">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-gray-400">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>

        <input
            type="search"
            wire:model.live.debounce.300ms="query"
            placeholder="{{ __('Rechercher un ouvrage…') }}"
            aria-label="{{ __('Rechercher un ouvrage') }}"
            role="combobox"
            aria-expanded="{{ $open ? 'true' : 'false' }}"
            aria-controls="global-search-results"
            class="w-full rounded-md border border-gray-300 bg-white py-2 pl-9 pr-3 text-sm text-gray-900 shadow-sm transition placeholder:text-gray-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-500"
        />
    </div>

    @if ($open)
        <div id="global-search-results" role="listbox" aria-label="{{ __('Résultats de recherche') }}" class="absolute z-40 mt-2 w-full rounded-md border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-800">
            @forelse ($this->results as $book)
                <a
                    href="{{ route('books.show', $book) }}"
                    wire:click="close"
                    role="option"
                    aria-selected="false"
                    class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700"
                >
                    <span class="font-medium">{{ $book->title }}</span>
                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $book->author->first_name }} {{ $book->author->last_name }}</span>
                </a>
            @empty
                <p class="px-4 py-2 text-sm text-gray-400">{{ __('Aucun résultat.') }}</p>
            @endforelse
        </div>
    @endif
</div>
