<div>
    <div class="mb-4 flex flex-wrap items-end gap-2">
        <x-ui.input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Rechercher dans la description…') }}" class="w-full max-w-xs" />

        <x-ui.select wire:model.live="subjectType" name="subjectType">
            <option value="">{{ __('Tous les types') }}</option>
            @foreach ($this->subjectTypes as $class => $label)
                <option value="{{ $class }}">{{ $label }}</option>
            @endforeach
        </x-ui.select>
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Date') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Auteur') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Action') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Description') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Modifications') }}</th>
        </x-slot:head>

        @forelse ($activities as $activity)
            <tr wire:key="activity-{{ $activity->id }}">
                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-500">{{ $activity->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 text-sm">{{ $activity->causer?->full_name ?? __('Système') }}</td>
                <td class="px-4 py-3 text-sm">
                    <x-ui.badge variant="neutral">{{ $activity->event ?? '—' }}</x-ui.badge>
                </td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $activity->description }}</td>
                <td class="px-4 py-3 text-xs text-gray-500">
                    @if ($activity->properties->has('attributes'))
                        {{ collect($activity->properties->get('attributes'))->keys()->join(', ') }}
                    @else
                        —
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-ui.empty-state :title="__('Aucune activité enregistrée.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($activities as $activity)
            <x-ui.mobile-row wire:key="activity-mobile-{{ $activity->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $activity->created_at->format('d/m/Y H:i') }}</p>
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $activity->causer?->full_name ?? __('Système') }}</span>
                </div>
                <x-ui.mobile-field :label="__('Action')">
                    <x-ui.badge variant="neutral">{{ $activity->event ?? '—' }}</x-ui.badge>
                </x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Description')">{{ $activity->description }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Modifications')">
                    @if ($activity->properties->has('attributes'))
                        {{ collect($activity->properties->get('attributes'))->keys()->join(', ') }}
                    @else
                        —
                    @endif
                </x-ui.mobile-field>
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucune activité enregistrée.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $activities->links() }}
    </div>
</div>
