<div>
    <div class="mb-4 flex justify-end">
        @can('books.manage')
            <x-ui.button variant="primary" wire:click="create">{{ __('Ajouter une collection') }}</x-ui.button>
        @endcan
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Nom') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Éditeur') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Ouvrages') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($collections as $collection)
            <tr wire:key="collection-{{ $collection->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $collection->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $collection->publisher?->name ?? '—' }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $collection->books()->count() }}</td>
                <td class="px-4 py-3 text-right text-sm">
                    @can('books.manage')
                        <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $collection->id }}')">{{ __('Modifier') }}</x-ui.button>
                        <x-ui.confirm wire="delete('{{ $collection->id }}')" :message="__('Archiver cette collection ?')" :confirmLabel="__('Archiver')">
                            <x-ui.button variant="danger" size="sm">{{ __('Archiver') }}</x-ui.button>
                        </x-ui.confirm>
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">
                    <x-ui.empty-state :title="__('Aucune collection pour le moment.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($collections as $collection)
            <x-ui.mobile-row wire:key="collection-mobile-{{ $collection->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $collection->name }}</p>
                    @can('books.manage')
                        <div class="flex gap-1">
                            <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $collection->id }}')">{{ __('Modifier') }}</x-ui.button>
                            <x-ui.confirm wire="delete('{{ $collection->id }}')" :message="__('Archiver cette collection ?')" :confirmLabel="__('Archiver')">
                                <x-ui.button variant="danger" size="sm">{{ __('Archiver') }}</x-ui.button>
                            </x-ui.confirm>
                        </div>
                    @endcan
                </div>
                <x-ui.mobile-field :label="__('Éditeur')">{{ $collection->publisher?->name ?? '—' }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Ouvrages')">{{ $collection->books()->count() }}</x-ui.mobile-field>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucune collection pour le moment.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $collections->links() }}
    </div>

    <x-ui.modal :show="$showModal" wireModel="showModal" :title="$editingId ? __('Modifier la collection') : __('Nouvelle collection')" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <x-ui.input wire:model="name" id="name" type="text" :label="__('Nom')" required />

            <x-ui.select wire:model="publisher_id" id="publisher_id" :label="__('Éditeur')">
                <option value="">{{ __('Aucun') }}</option>
                @foreach ($this->publishers as $publisher)
                    <option value="{{ $publisher->id }}">{{ $publisher->name }}</option>
                @endforeach
            </x-ui.select>

            <div>
                <label class="block text-sm font-medium">{{ __('Description') }}</label>
                <textarea wire:model="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-800"></textarea>
                @error('description') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
