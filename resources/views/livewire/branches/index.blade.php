<div>
    <div class="mb-4 flex justify-end">
        @can('create', App\Models\Branch::class)
            <x-ui.button variant="primary" wire:click="create">{{ __('Ajouter une succursale') }}</x-ui.button>
        @endcan
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Nom') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Code') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Localisation') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Statut') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($branches as $branch)
            <tr wire:key="branch-{{ $branch->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $branch->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $branch->code }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $branch->quartier->name }}, {{ $branch->quartier->arrondissement->commune->name }}</td>
                <td class="px-4 py-3 text-sm">
                    @if ($branch->is_active)
                        <x-ui.badge variant="success">{{ __('Active') }}</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral">{{ __('Inactive') }}</x-ui.badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-right text-sm">
                    @can('update', $branch)
                        <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $branch->id }}')">{{ __('Modifier') }}</x-ui.button>
                    @endcan
                    @can('delete', $branch)
                        <x-ui.confirm wire="delete('{{ $branch->id }}')" :message="__('Archiver cette succursale ?')" :confirmLabel="__('Archiver')">
                            <x-ui.button variant="danger" size="sm" class="ml-3">{{ __('Archiver') }}</x-ui.button>
                        </x-ui.confirm>
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-ui.empty-state :title="__('Aucune succursale pour le moment.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($branches as $branch)
            <x-ui.mobile-row wire:key="branch-mobile-{{ $branch->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $branch->name }}</p>
                    <div class="flex gap-2">
                        @can('update', $branch)
                            <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $branch->id }}')">{{ __('Modifier') }}</x-ui.button>
                        @endcan
                        @can('delete', $branch)
                            <x-ui.confirm wire="delete('{{ $branch->id }}')" :message="__('Archiver cette succursale ?')" :confirmLabel="__('Archiver')">
                                <x-ui.button variant="danger" size="sm">{{ __('Archiver') }}</x-ui.button>
                            </x-ui.confirm>
                        @endcan
                    </div>
                </div>
                <x-ui.mobile-field :label="__('Code')">{{ $branch->code }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Localisation')">{{ $branch->quartier->name }}, {{ $branch->quartier->arrondissement->commune->name }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Statut')">
                    @if ($branch->is_active)
                        <x-ui.badge variant="success">{{ __('Active') }}</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral">{{ __('Inactive') }}</x-ui.badge>
                    @endif
                </x-ui.mobile-field>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucune succursale pour le moment.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $branches->links() }}
    </div>

    <x-ui.modal :show="$showModal" wireModel="showModal" :title="$editingId ? __('Modifier la succursale') : __('Nouvelle succursale')" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input wire:model="name" id="name" type="text" :label="__('Nom')" required />
                <x-ui.input wire:model="code" id="code" type="text" :label="__('Code')" required />
            </div>

            <x-ui.input wire:model="address" id="address" type="text" :label="__('Adresse')" />

            <x-location-picker />

            <x-ui.input wire:model="phone" id="phone" type="text" :label="__('Téléphone')" required />

            <x-ui.input wire:model="email" id="email" type="email" :label="__('E-mail')" />

            <label class="flex items-center gap-2 text-sm">
                <input wire:model="is_active" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                {{ __('Succursale active') }}
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
