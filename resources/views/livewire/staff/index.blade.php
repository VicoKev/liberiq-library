<div>
    @can('create', App\Models\User::class)
        <div class="mb-4 flex justify-end">
            <x-ui.button variant="primary" wire:click="$set('showInviteModal', true)">{{ __('Inviter un membre du personnel') }}</x-ui.button>
        </div>
    @endcan

    @can('create', App\Models\User::class)
        @if ($this->pendingInvitations->isNotEmpty())
            <x-ui.card :title="__('Invitations en attente')" class="mb-6">
                <ul class="space-y-2 text-sm">
                    @foreach ($this->pendingInvitations as $invitation)
                        <li wire:key="invitation-{{ $invitation->id }}" class="flex items-center justify-between border-b border-gray-100 pb-2 last:border-0 dark:border-gray-800">
                            <span>
                                {{ $invitation->email }}
                                <x-ui.badge variant="neutral" class="ml-1">{{ $invitation->role }}</x-ui.badge>
                            </span>
                            <x-ui.confirm wire="cancelInvitation('{{ $invitation->id }}')" :message="__('Annuler cette invitation ?')" :confirmLabel="__('Annuler')">
                                <button type="button" class="text-xs text-danger hover:underline">
                                    {{ __('Annuler') }}
                                </button>
                            </x-ui.confirm>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif
    @endcan

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Nom') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('E-mail') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Rôles') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Succursales') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($users as $user)
            <tr wire:key="user-{{ $user->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $user->full_name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $user->email }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">
                    @forelse ($user->roles as $role)
                        <x-ui.badge variant="info" class="mr-1">{{ $role->name }}</x-ui.badge>
                    @empty
                        <span class="text-gray-400">—</span>
                    @endforelse
                </td>
                <td class="px-4 py-3 text-sm text-gray-500">
                    {{ $user->branches->pluck('name')->join(', ') ?: '—' }}
                </td>
                <td class="px-4 py-3 text-right text-sm">
                    @can('manageRoles', $user)
                        <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $user->id }}')">{{ __('Gérer les rôles') }}</x-ui.button>
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-ui.empty-state :title="__('Aucun membre du personnel')" :description="__('Les comptes du personnel apparaîtront ici.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($users as $user)
            <x-ui.mobile-row wire:key="user-mobile-{{ $user->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $user->full_name }}</p>
                    @can('manageRoles', $user)
                        <x-ui.button variant="ghost" size="sm" wire:click="edit('{{ $user->id }}')">{{ __('Gérer') }}</x-ui.button>
                    @endcan
                </div>
                <x-ui.mobile-field :label="__('E-mail')">{{ $user->email }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Rôles')">
                    @forelse ($user->roles as $role)
                        <x-ui.badge variant="info">{{ $role->name }}</x-ui.badge>
                    @empty
                        —
                    @endforelse
                </x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Succursales')">{{ $user->branches->pluck('name')->join(', ') ?: '—' }}</x-ui.mobile-field>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucun membre du personnel')" :description="__('Les comptes du personnel apparaîtront ici.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>

    <x-ui.modal :show="$showModal" wireModel="showModal" :title="__('Rôles et succursales')" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <div>
                <p class="mb-2 text-sm font-medium">{{ __('Rôles') }}</p>
                <div class="space-y-2">
                    @foreach ($this->roles as $role)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="selectedRoles" value="{{ $role->name }}" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            {{ $role->name }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <p class="mb-2 text-sm font-medium">{{ __('Succursales affectées') }}</p>
                <div class="space-y-2">
                    @foreach ($this->branches as $branch)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="selectedBranches" value="{{ $branch->id }}" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            {{ $branch->name }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal :show="$showInviteModal" wireModel="showInviteModal" :title="__('Inviter un membre du personnel')" maxWidth="md">
        <form wire:submit="invite" class="space-y-4">
            <x-ui.input wire:model="inviteEmail" id="inviteEmail" type="email" :label="__('E-mail')" required />

            <x-ui.select wire:model="inviteRole" id="inviteRole" :label="__('Rôle')" required>
                <option value="">{{ __('Sélectionner…') }}</option>
                @foreach ($this->assignableRoles as $role)
                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                @endforeach
            </x-ui.select>

            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ __("La personne recevra un e-mail avec un lien pour créer son mot de passe et activer son compte.") }}
            </p>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="ghost" wire:click="$set('showInviteModal', false)">{{ __('Annuler') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __("Envoyer l'invitation") }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
