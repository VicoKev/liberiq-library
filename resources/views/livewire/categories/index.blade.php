<div>
    <div class="mb-4 flex justify-end">
        @can('books.manage')
            <x-ui.button variant="primary" wire:click="create">{{ __('Ajouter une catégorie') }}</x-ui.button>
        @endcan
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Nom') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Description') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Ouvrages') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($categories as $category)
            <tr wire:key="category-{{ $category->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $category->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ Str::limit($category->description, 60) }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $category->books()->count() }}</td>
                <td class="px-4 py-3 text-right text-sm">
                    @can('books.manage')
                        <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $category->id }}')">{{ __('Modifier') }}</x-ui.button>
                        <x-ui.confirm wire="delete('{{ $category->id }}')" :message="__('Archiver cette catégorie ?')" :confirmLabel="__('Archiver')">
                            <x-ui.button variant="danger" size="sm" class="ml-3">{{ __('Archiver') }}</x-ui.button>
                        </x-ui.confirm>
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">
                    <x-ui.empty-state :title="__('Aucune catégorie pour le moment.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($categories as $category)
            <x-ui.mobile-row wire:key="category-mobile-{{ $category->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $category->name }}</p>
                    @can('books.manage')
                        <div class="flex gap-2">
                            <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $category->id }}')">{{ __('Modifier') }}</x-ui.button>
                            <x-ui.confirm wire="delete('{{ $category->id }}')" :message="__('Archiver cette catégorie ?')" :confirmLabel="__('Archiver')">
                                <x-ui.button variant="danger" size="sm">{{ __('Archiver') }}</x-ui.button>
                            </x-ui.confirm>
                        </div>
                    @endcan
                </div>
                <x-ui.mobile-field :label="__('Description')">{{ Str::limit($category->description, 60) }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Ouvrages')">{{ $category->books()->count() }}</x-ui.mobile-field>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucune catégorie pour le moment.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $categories->links() }}
    </div>

    <x-ui.modal :show="$showModal" wireModel="showModal" :title="$editingId ? __('Modifier la catégorie') : __('Nouvelle catégorie')" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <x-ui.input wire:model="name" id="name" type="text" :label="__('Nom')" required />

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
