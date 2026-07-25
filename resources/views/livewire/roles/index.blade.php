<div>
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
        {{ __('Cochez ou décochez une permission pour l’attribuer ou la retirer immédiatement à un rôle.') }}
    </p>

    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
            <thead class="bg-gray-50 dark:bg-gray-900">
                <tr>
                    <th class="sticky left-0 bg-gray-50 px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:bg-gray-900">
                        {{ __('Permission') }}
                    </th>
                    @foreach ($this->roles as $role)
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-500">{{ $role->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @foreach ($this->permissions as $permission)
                    <tr wire:key="permission-{{ $permission->uuid }}">
                        <td class="sticky left-0 bg-white px-4 py-3 text-sm dark:bg-gray-900">
                            <p class="font-medium">{{ $permission->name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $permission->description }}</p>
                        </td>

                        @foreach ($this->roles as $role)
                            <td class="px-4 py-3 text-center">
                                @if ($role->name === 'Super Admin')
                                    <x-ui.badge variant="brand">{{ __('Tous droits') }}</x-ui.badge>
                                @else
                                    <input
                                        type="checkbox"
                                        wire:click="togglePermission('{{ $role->uuid }}', '{{ $permission->name }}')"
                                        @checked($role->permissions->contains('name', $permission->name))
                                        class="size-4 rounded border-gray-300 text-brand focus:ring-brand/20 dark:border-gray-700 dark:bg-gray-800"
                                    />
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
