<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold capitalize">{{ $this->monthLabel }}</h2>

        <div class="flex items-center gap-2">
            <x-ui.button variant="secondary" size="sm" wire:click="previousMonth" aria-label="{{ __('Mois précédent') }}">
                &larr;
            </x-ui.button>
            <x-ui.button variant="secondary" size="sm" wire:click="goToToday">{{ __("Aujourd'hui") }}</x-ui.button>
            <x-ui.button variant="secondary" size="sm" wire:click="nextMonth" aria-label="{{ __('Mois suivant') }}">
                &rarr;
            </x-ui.button>
        </div>
    </div>

    <div class="mb-3 flex flex-wrap gap-4 text-xs text-gray-500 dark:text-gray-400">
        <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-warning"></span>{{ __('Retours prévus') }}</span>
        <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-info"></span>{{ __('Réservations à retirer') }}</span>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
        <table class="w-full min-w-[640px] table-fixed border-collapse">
            <thead class="bg-gray-50 dark:bg-gray-900">
                <tr>
                    @foreach ([__('Lun'), __('Mar'), __('Mer'), __('Jeu'), __('Ven'), __('Sam'), __('Dim')] as $dayName)
                        <th class="border-b border-gray-200 px-2 py-2 text-xs font-medium uppercase text-gray-500 dark:border-gray-800">{{ $dayName }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($this->weeks as $week)
                    <tr>
                        @foreach ($week as $day)
                            <td
                                @class([
                                    'h-24 min-h-24 max-w-0 truncate align-top border border-gray-100 p-2 dark:border-gray-800',
                                    'bg-gray-50 dark:bg-gray-900/50' => ! $day->isCurrentMonth,
                                ])
                            >
                                <span @class([
                                    'inline-flex size-6 items-center justify-center rounded-full text-xs',
                                    'font-semibold text-white bg-brand' => $day->isToday,
                                    'text-gray-400 dark:text-gray-600' => ! $day->isCurrentMonth,
                                    'text-gray-700 dark:text-gray-300' => $day->isCurrentMonth && ! $day->isToday,
                                ])>
                                    {{ $day->date->day }}
                                </span>

                                <div class="mt-1 space-y-1">
                                    @if ($day->dueCount > 0)
                                        <x-ui.badge variant="warning" class="block w-fit">{{ $day->dueCount }} {{ __('retour(s)') }}</x-ui.badge>
                                    @endif

                                    @if ($day->expiringCount > 0)
                                        <x-ui.badge variant="info" class="block w-fit">{{ $day->expiringCount }} {{ __('réservation(s)') }}</x-ui.badge>
                                    @endif
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
