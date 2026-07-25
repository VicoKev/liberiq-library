<div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($wishlistItems as $wishlistItem)
            <div wire:key="wishlist-item-{{ $wishlistItem->id }}" class="flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <div class="relative aspect-2/3 w-full overflow-hidden bg-gray-100 dark:bg-gray-800">
                    <a href="{{ route('books.show', $wishlistItem->book) }}" class="block h-full w-full">
                        <img src="{{ $wishlistItem->book->cover_url }}" alt="{{ $wishlistItem->book->title }}" class="h-full w-full object-cover" />
                    </a>
                    <x-ui.wishlist-button :book-id="$wishlistItem->book->id" :wishlisted="true" class="absolute top-2 right-2 rounded-full bg-white/90 p-1.5 shadow-sm dark:bg-gray-900/90" />
                </div>
                <div class="flex flex-1 flex-col gap-1 p-3">
                    <a href="{{ route('books.show', $wishlistItem->book) }}" class="text-sm font-medium hover:underline">{{ $wishlistItem->book->title }}</a>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $wishlistItem->book->author->first_name }} {{ $wishlistItem->book->author->last_name }}</p>
                    @if ($wishlistItem->book->is_available)
                        <x-ui.badge variant="success" class="mt-1 self-start">{{ __('Disponible') }}</x-ui.badge>
                    @else
                        <x-ui.badge variant="danger" class="mt-1 self-start">{{ __('Indisponible') }}</x-ui.badge>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-ui.empty-state :title="__('Votre liste de souhaits est vide.')" :description="__('Ajoutez des ouvrages depuis le catalogue en cliquant sur le cœur.')" />
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $wishlistItems->links() }}
    </div>
</div>
