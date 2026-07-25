<div>
    <div class="mb-4 flex items-center justify-between gap-4">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Rechercher un auteur…') }}"
            class="w-full max-w-xs rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-800" />

        @can('books.manage')
            <x-ui.button variant="primary" wire:click="create">{{ __('Ajouter un auteur') }}</x-ui.button>
        @endcan
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Nom') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Nationalité') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Ouvrages') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($authors as $author)
            <tr wire:key="author-{{ $author->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $author->first_name }} {{ $author->last_name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $author->nationality }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $author->books()->count() }}</td>
                <td class="px-4 py-3 text-right text-sm">
                    @can('books.manage')
                        <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $author->id }}')">{{ __('Modifier') }}</x-ui.button>
                        <x-ui.confirm wire="delete('{{ $author->id }}')" :message="__('Archiver cet auteur ?')" :confirmLabel="__('Archiver')">
                            <x-ui.button variant="danger" size="sm" class="ml-3">{{ __('Archiver') }}</x-ui.button>
                        </x-ui.confirm>
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">
                    <x-ui.empty-state :title="__('Aucun auteur pour le moment.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($authors as $author)
            <x-ui.mobile-row wire:key="author-mobile-{{ $author->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $author->first_name }} {{ $author->last_name }}</p>
                    @can('books.manage')
                        <div class="flex gap-2">
                            <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $author->id }}')">{{ __('Modifier') }}</x-ui.button>
                            <x-ui.confirm wire="delete('{{ $author->id }}')" :message="__('Archiver cet auteur ?')" :confirmLabel="__('Archiver')">
                                <x-ui.button variant="danger" size="sm">{{ __('Archiver') }}</x-ui.button>
                            </x-ui.confirm>
                        </div>
                    @endcan
                </div>
                <x-ui.mobile-field :label="__('Nationalité')">{{ $author->nationality }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Ouvrages')">{{ $author->books()->count() }}</x-ui.mobile-field>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucun auteur pour le moment.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $authors->links() }}
    </div>

    <x-ui.modal :show="$showModal" wireModel="showModal" :title="$editingId ? __('Modifier l\'auteur') : __('Nouvel auteur')" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input wire:model="first_name" id="first_name" type="text" :label="__('Prénom')" required />
                <x-ui.input wire:model="last_name" id="last_name" type="text" :label="__('Nom')" required />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input wire:model="birth_date" id="birth_date" type="date" :label="__('Date de naissance')" />
                <x-ui.input wire:model="nationality" id="nationality" type="text" :label="__('Nationalité')" />
            </div>

            <div>
                <label class="block text-sm font-medium">{{ __('Biographie') }}</label>
                <textarea wire:model="bio" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-800"></textarea>
                @error('bio') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
