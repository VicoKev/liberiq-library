<div>
    <div class="mb-4 flex justify-end">
        <x-ui.button variant="primary" wire:click="create">{{ __('Ajouter une formule') }}</x-ui.button>
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Nom') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Quota emprunts') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Durée de prêt') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Prix') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Statut') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($plans as $plan)
            <tr wire:key="plan-{{ $plan->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $plan->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $plan->max_simultaneous_borrowings }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $plan->loan_duration_days }} {{ __('jours') }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ number_format((float) $plan->price, 0, ',', ' ') }} {{ config('circulation.penalty.currency') }}</td>
                <td class="px-4 py-3 text-sm">
                    @if ($plan->is_active)
                        <x-ui.badge variant="success">{{ __('Active') }}</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral">{{ __('Inactive') }}</x-ui.badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-right text-sm">
                    <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $plan->id }}')">{{ __('Modifier') }}</x-ui.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-ui.empty-state :title="__('Aucune formule pour le moment.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($plans as $plan)
            <x-ui.mobile-row wire:key="plan-mobile-{{ $plan->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $plan->name }}</p>
                    <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $plan->id }}')">{{ __('Modifier') }}</x-ui.button>
                </div>
                <x-ui.mobile-field :label="__('Quota emprunts')">{{ $plan->max_simultaneous_borrowings }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Durée de prêt')">{{ $plan->loan_duration_days }} {{ __('jours') }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Prix')">{{ number_format((float) $plan->price, 0, ',', ' ') }} {{ config('circulation.penalty.currency') }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Statut')">
                    @if ($plan->is_active)
                        <x-ui.badge variant="success">{{ __('Active') }}</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral">{{ __('Inactive') }}</x-ui.badge>
                    @endif
                </x-ui.mobile-field>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucune formule pour le moment.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $plans->links() }}
    </div>

    <x-ui.modal :show="$showModal" wireModel="showModal" :title="$editingId ? __('Modifier la formule') : __('Nouvelle formule')" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <x-ui.input wire:model="name" id="name" type="text" :label="__('Nom')" required />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input wire:model="max_simultaneous_borrowings" id="max_simultaneous_borrowings" type="number" min="1" :label="__('Emprunts simultanés max.')" required />
                <x-ui.input wire:model="loan_duration_days" id="loan_duration_days" type="number" min="1" :label="__('Durée de prêt (jours)')" required />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input wire:model="price" id="price" type="number" step="0.01" min="0" :label="__('Prix').' ('.config('circulation.penalty.currency').')'" required />
                <x-ui.input wire:model="duration_days" id="duration_days" type="number" min="1" :label="__('Durée abonnement (jours)')" required />
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Description') }}</label>
                <textarea wire:model="description" id="description" rows="2" class="block w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 shadow-sm transition focus:outline-none focus:ring-2 dark:bg-gray-800 dark:text-white {{ $errors->has('description') ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-gray-300 focus:border-brand focus:ring-brand/20 dark:border-gray-700' }}"></textarea>
                @error('description') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input wire:model="is_active" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                {{ __('Formule active') }}
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
