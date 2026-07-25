<div>
    <div class="mb-6 flex flex-col gap-6 rounded-lg border border-gray-200 bg-white p-6 sm:flex-row dark:border-gray-800 dark:bg-gray-900">
        <div class="w-full max-w-50 shrink-0">
            <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" class="aspect-2/3 w-full rounded-md object-cover" />

            @can('update', $book)
                <form wire:submit="uploadCover" class="mt-3 space-y-2">
                    <input type="file" wire:model="cover" accept="image/*" class="block w-full text-xs" />
                    @error('cover') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                    <x-ui.button type="submit" size="sm" wire:loading.attr="disabled" class="w-full">
                        {{ __('Mettre à jour la couverture') }}
                    </x-ui.button>
                </form>
            @endcan
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-3">
                <h1 class="text-xl font-semibold">{{ $book->title }}</h1>
                <x-ui.wishlist-button :book-id="$book->id" :wishlisted="$this->isWishlisted" class="shrink-0" />
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $book->author->first_name }} {{ $book->author->last_name }}</p>
            <x-ui.star-rating class="mt-2" :rating="$book->average_rating" :count="$book->reviews_count" />

            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                <x-ui.badge variant="neutral">{{ $book->category->name }}</x-ui.badge>
                @if ($book->publisher)
                    <x-ui.badge variant="neutral">{{ $book->publisher->name }}</x-ui.badge>
                @endif
                @if ($book->collection)
                    <x-ui.badge variant="neutral">
                        {{ $book->collection->name }}@if ($book->collection_number) #{{ $book->collection_number }} @endif
                    </x-ui.badge>
                @endif
                @if ($book->is_available)
                    <x-ui.badge variant="success">{{ __(':count disponible(s)', ['count' => $book->available_copies]) }}</x-ui.badge>
                @else
                    <x-ui.badge variant="danger">{{ __('Indisponible') }}</x-ui.badge>
                @endif
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-2 text-sm sm:grid-cols-3">
                <div><dt class="text-gray-500 dark:text-gray-400">{{ __('ISBN') }}</dt><dd>{{ $book->isbn ?? '—' }}</dd></div>
                <div><dt class="text-gray-500 dark:text-gray-400">{{ __('Année') }}</dt><dd>{{ $book->publication_year ?? '—' }}</dd></div>
                <div><dt class="text-gray-500 dark:text-gray-400">{{ __('Langue') }}</dt><dd>{{ strtoupper($book->language) }}</dd></div>
            </dl>

            @if ($book->description)
                <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">{{ $book->description }}</p>
            @endif
        </div>
    </div>

    @if (! $book->is_available)
        <div class="mb-6 rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
            @if ($this->myActiveReservation)
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    {{ $this->myActiveReservation->status === App\Enums\ReservationStatus::READY
                        ? __('Cet ouvrage vous est réservé et disponible au retrait.')
                        : __('Vous avez déjà une réservation en attente pour cet ouvrage.') }}
                </p>
            @else
                <h3 class="text-sm font-semibold">{{ __('Aucun exemplaire disponible') }}</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('Réservez cet ouvrage : vous serez averti dès qu\'un exemplaire redevient disponible.') }}</p>

                <form wire:submit="reserve" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <x-ui.select wire:model="reserveBranchId" id="reserveBranchId" :label="__('Succursale de retrait')">
                            <option value="">{{ __('Sélectionner…') }}</option>
                            @foreach ($this->branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled">
                        {{ __('Réserver') }}
                    </x-ui.button>
                </form>
            @endif
        </div>
    @endif

    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg font-semibold">{{ __('Exemplaires') }}</h2>
        @can('create', App\Models\Copy::class)
            <x-ui.button variant="primary" wire:click="addCopy">{{ __('Ajouter un exemplaire') }}</x-ui.button>
        @endcan
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Code-barres') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Succursale') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Rayon') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('État') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Statut') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($copies as $copy)
            <tr wire:key="copy-{{ $copy->id }}">
                <td class="px-4 py-3 text-sm font-mono">{{ $copy->barcode }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $copy->branch->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $copy->shelf?->name ?? '—' }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $copy->condition }}</td>
                <td class="px-4 py-3 text-sm">
                    <x-ui.badge :variant="match (true) {
                        $copy->status === App\Enums\CopyStatus::AVAILABLE => 'success',
                        in_array($copy->status, [App\Enums\CopyStatus::LOST, App\Enums\CopyStatus::WITHDRAWN], true) => 'danger',
                        default => 'warning',
                    }">{{ $copy->status->label() }}</x-ui.badge>
                </td>
                <td class="px-4 py-3 text-right text-sm">
                    @can('update', $copy)
                        <button type="button" wire:click="editCopy('{{ $copy->id }}')" class="text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Modifier') }}</button>
                    @endcan
                    @can('transfer', $copy)
                        @if ($copy->status === App\Enums\CopyStatus::AVAILABLE)
                            <button type="button" wire:click="transferCopy('{{ $copy->id }}')" class="ml-3 text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Transférer') }}</button>
                        @endif
                    @endcan
                    @can('delete', $copy)
                        <x-ui.confirm wire="deleteCopy('{{ $copy->id }}')" :message="__('Retirer cet exemplaire ?')" :confirmLabel="__('Retirer')">
                            <button type="button" class="ml-3 text-danger hover:underline">{{ __('Retirer') }}</button>
                        </x-ui.confirm>
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-ui.empty-state :title="__('Aucun exemplaire enregistré.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($copies as $copy)
            <x-ui.mobile-row wire:key="copy-mobile-{{ $copy->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-mono font-medium">{{ $copy->barcode }}</p>
                    <x-ui.badge :variant="match (true) {
                        $copy->status === App\Enums\CopyStatus::AVAILABLE => 'success',
                        in_array($copy->status, [App\Enums\CopyStatus::LOST, App\Enums\CopyStatus::WITHDRAWN], true) => 'danger',
                        default => 'warning',
                    }">{{ $copy->status->label() }}</x-ui.badge>
                </div>
                <x-ui.mobile-field :label="__('Succursale')">{{ $copy->branch->name }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Rayon')">{{ $copy->shelf?->name ?? '—' }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('État')">{{ $copy->condition }}</x-ui.mobile-field>
                <div class="flex justify-end gap-3 pt-1 text-sm">
                    @can('update', $copy)
                        <button type="button" wire:click="editCopy('{{ $copy->id }}')" class="text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Modifier') }}</button>
                    @endcan
                    @can('transfer', $copy)
                        @if ($copy->status === App\Enums\CopyStatus::AVAILABLE)
                            <button type="button" wire:click="transferCopy('{{ $copy->id }}')" class="text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Transférer') }}</button>
                        @endif
                    @endcan
                    @can('delete', $copy)
                        <x-ui.confirm wire="deleteCopy('{{ $copy->id }}')" :message="__('Retirer cet exemplaire ?')" :confirmLabel="__('Retirer')">
                            <button type="button" class="text-danger hover:underline">{{ __('Retirer') }}</button>
                        </x-ui.confirm>
                    @endcan
                </div>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucun exemplaire enregistré.')" />
        @endforelse
    </div>

    <div class="mt-8">
        <h2 class="mb-4 text-lg font-semibold">{{ __('Avis des lecteurs') }}</h2>

        @if ($this->canReview)
            <form wire:submit="submitReview" class="mb-4 rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <span id="rating-label" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Votre note') }}</span>
                <div class="flex items-center gap-1" role="radiogroup" aria-labelledby="rating-label">
                    @for ($i = 1; $i <= 5; $i++)
                        <button
                            type="button"
                            wire:click="$set('rating', {{ $i }})"
                            role="radio"
                            aria-checked="{{ $i === $rating ? 'true' : 'false' }}"
                            aria-label="{{ trans_choice(':count étoile|:count étoiles', $i, ['count' => $i]) }}"
                            class="text-warning"
                        >
                            <svg class="size-6" viewBox="0 0 24 24" fill="{{ $i <= $rating ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                            </svg>
                        </button>
                    @endfor
                </div>
                @error('rating') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror

                <div class="mt-3">
                    <label for="reviewComment" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Commentaire') }}</label>
                    <textarea wire:model="reviewComment" id="reviewComment" rows="2" class="block w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 shadow-sm transition focus:outline-none focus:ring-2 dark:bg-gray-800 dark:text-white {{ $errors->has('reviewComment') ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-gray-300 focus:border-brand focus:ring-brand/20 dark:border-gray-700' }}"></textarea>
                    @error('reviewComment') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="mt-3 flex justify-end">
                    <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled">{{ __('Publier mon avis') }}</x-ui.button>
                </div>
            </form>
        @endif

        <div class="space-y-3">
            @forelse ($reviews as $review)
                <div wire:key="review-{{ $review->id }}" class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium">{{ $review->user->first_name }} {{ $review->user->last_name }}</p>
                            <x-ui.star-rating class="mt-1" :rating="$review->rating" />
                        </div>
                        @can('delete', $review)
                            <x-ui.confirm wire="deleteReview('{{ $review->id }}')" :message="__('Supprimer cet avis ?')" :confirmLabel="__('Supprimer')">
                                <button type="button" class="text-xs text-danger hover:underline">{{ __('Supprimer') }}</button>
                            </x-ui.confirm>
                        @endcan
                    </div>
                    @if ($review->comment)
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ $review->comment }}</p>
                    @endif
                </div>
            @empty
                <x-ui.empty-state :title="__('Aucun avis pour le moment.')" />
            @endforelse
        </div>
    </div>

    @if ($this->recommendedBooks->isNotEmpty())
        <div class="mt-8">
            <h2 class="mb-4 text-lg font-semibold">{{ __('Les lecteurs ont aussi emprunté') }}</h2>

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($this->recommendedBooks as $recommendedBook)
                    <a href="{{ route('books.show', $recommendedBook) }}" wire:key="recommended-{{ $recommendedBook->id }}" class="block">
                        <div class="aspect-2/3 w-full overflow-hidden rounded-md bg-gray-100 dark:bg-gray-800">
                            <img src="{{ $recommendedBook->cover_url }}" alt="{{ $recommendedBook->title }}" class="h-full w-full object-cover" />
                        </div>
                        <p class="mt-1.5 truncate text-xs font-medium">{{ $recommendedBook->title }}</p>
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $recommendedBook->author->first_name }} {{ $recommendedBook->author->last_name }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <x-ui.modal :show="$showCopyModal" wireModel="showCopyModal" :title="$editingCopyId ? __('Modifier l\'exemplaire') : __('Nouvel exemplaire')" maxWidth="lg">
        <form wire:submit="saveCopy" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.select wire:model.live="branch_id" id="branch_id" :label="__('Succursale')" required>
                    <option value="">{{ __('Sélectionner…') }}</option>
                    @foreach ($this->branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select wire:model="shelf_id" id="shelf_id" :label="__('Rayon')">
                    <option value="">{{ __('Aucun') }}</option>
                    @foreach ($this->shelves as $shelf)
                        <option value="{{ $shelf->id }}">{{ $shelf->name }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="flex items-end gap-2">
                <x-ui.input wire:model="barcode" id="barcode" type="text" class="flex-1 font-mono" :label="__('Code-barres')" required />
                <x-barcode-scanner wire="barcode" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.select wire:model="condition" id="condition" :label="__('État physique')" required>
                    <option value="new">{{ __('Neuf') }}</option>
                    <option value="good">{{ __('Bon') }}</option>
                    <option value="worn">{{ __('Usé') }}</option>
                    <option value="damaged">{{ __('Endommagé') }}</option>
                </x-ui.select>
                <x-ui.select wire:model="status" id="status" :label="__('Statut')" required>
                    @foreach ($this->copyStatuses as $copyStatus)
                        <option value="{{ $copyStatus->value }}">{{ $copyStatus->label() }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Notes') }}</label>
                <textarea wire:model="notes" id="notes" rows="2" class="block w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 shadow-sm transition focus:outline-none focus:ring-2 dark:bg-gray-800 dark:text-white {{ $errors->has('notes') ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-gray-300 focus:border-brand focus:ring-brand/20 dark:border-gray-700' }}"></textarea>
                @error('notes') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showCopyModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal :show="$showTransferModal" wireModel="showTransferModal" :title="__('Transférer l\'exemplaire')" maxWidth="sm">
        <form wire:submit="saveTransfer" class="space-y-4">
            <x-ui.select wire:model.live="transferBranchId" id="transferBranchId" :label="__('Succursale de destination')" required>
                <option value="">{{ __('Sélectionner…') }}</option>
                @foreach ($this->branches as $branch)
                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select wire:model="transferShelfId" id="transferShelfId" :label="__('Rayon')" :disabled="! $transferBranchId">
                <option value="">{{ __('Aucun') }}</option>
                @foreach ($this->transferShelves as $shelf)
                    <option value="{{ $shelf->id }}">{{ $shelf->name }}</option>
                @endforeach
            </x-ui.select>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showTransferModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Transférer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
