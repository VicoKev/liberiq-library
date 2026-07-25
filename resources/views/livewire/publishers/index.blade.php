<div>
    <div class="mb-4 flex justify-end">
        @can('books.manage')
            <x-ui.button variant="primary" wire:click="create">{{ __('Ajouter un éditeur') }}</x-ui.button>
        @endcan
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Nom') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Pays') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Ouvrages') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($publishers as $publisher)
            <tr wire:key="publisher-{{ $publisher->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $publisher->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $publisher->country }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $publisher->books()->count() }}</td>
                <td class="px-4 py-3 text-right text-sm">
                    @can('books.manage')
                        <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $publisher->id }}')">{{ __('Modifier') }}</x-ui.button>
                        <x-ui.confirm wire="delete('{{ $publisher->id }}')" :message="__('Archiver cet éditeur ?')" :confirmLabel="__('Archiver')">
                            <x-ui.button variant="danger" size="sm">{{ __('Archiver') }}</x-ui.button>
                        </x-ui.confirm>
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">
                    <x-ui.empty-state :title="__('Aucun éditeur pour le moment.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($publishers as $publisher)
            <x-ui.mobile-row wire:key="publisher-mobile-{{ $publisher->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $publisher->name }}</p>
                    @can('books.manage')
                        <div class="flex gap-1">
                            <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $publisher->id }}')">{{ __('Modifier') }}</x-ui.button>
                            <x-ui.confirm wire="delete('{{ $publisher->id }}')" :message="__('Archiver cet éditeur ?')" :confirmLabel="__('Archiver')">
                                <x-ui.button variant="danger" size="sm">{{ __('Archiver') }}</x-ui.button>
                            </x-ui.confirm>
                        </div>
                    @endcan
                </div>
                <x-ui.mobile-field :label="__('Pays')">{{ $publisher->country }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Ouvrages')">{{ $publisher->books()->count() }}</x-ui.mobile-field>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucun éditeur pour le moment.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $publishers->links() }}
    </div>

    <x-ui.modal :show="$showModal" wireModel="showModal" :title="$editingId ? __('Modifier l\'éditeur') : __('Nouvel éditeur')" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <x-ui.input wire:model="name" id="name" type="text" :label="__('Nom')" required />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input wire:model="country" id="country" type="text" :label="__('Pays')" />
                <x-ui.input wire:model="website" id="website" type="url" :label="__('Site web')" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
