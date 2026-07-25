<div>
    <div class="mb-4 flex justify-end">
        <x-ui.button variant="secondary" wire:click="exportPdf">{{ __('Exporter PDF') }}</x-ui.button>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card :label="__('Emprunts (total)')" :value="$this->overview['total_borrowings']" />
        <x-ui.stat-card :label="__('Emprunts en cours')" :value="$this->overview['active_borrowings']" />
        <x-ui.stat-card :label="__('Taux de retard')" :value="$this->overview['overdue_rate'].'%'" value-class="text-warning" />
    </div>

    @if ($this->overview['monthly_trend']->sum('total') > 0)
        <x-ui.card :title="__('Tendance des emprunts (6 derniers mois)')" class="mb-6">
            <div
                x-data
                x-init="renderLineChart($el, {
                    categories: @js($this->overview['monthly_trend']->pluck('label')),
                    series: @js($this->overview['monthly_trend']->pluck('total')),
                    label: @js(__('Emprunts')),
                })"
            ></div>
        </x-ui.card>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('Ouvrages les plus empruntés')">
            @if ($this->overview['top_books']->isEmpty())
                <x-ui.empty-state :title="__('Aucune donnée.')" />
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($this->overview['top_books'] as $row)
                        <li class="flex items-center justify-between border-b border-gray-100 pb-2 last:border-0 dark:border-gray-800">
                            <span>{{ $row['title'] }}</span>
                            <span class="text-gray-400">{{ $row['total'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Catégories les plus empruntées')">
            @if ($this->overview['top_categories']->isEmpty())
                <x-ui.empty-state :title="__('Aucune donnée.')" />
            @else
                <div
                    x-data
                    x-init="renderBarChart($el, {
                        categories: @js($this->overview['top_categories']->pluck('name')),
                        series: @js($this->overview['top_categories']->pluck('total')),
                        label: @js(__('Emprunts')),
                    })"
                ></div>

                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($this->overview['top_categories'] as $row)
                        <li class="flex items-center justify-between border-b border-gray-100 pb-2 last:border-0 dark:border-gray-800">
                            <span>{{ $row['name'] }}</span>
                            <span class="text-gray-400">{{ $row['total'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Membres les plus actifs')">
            @if ($this->overview['top_borrowers']->isEmpty())
                <x-ui.empty-state :title="__('Aucune donnée.')" />
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($this->overview['top_borrowers'] as $row)
                        <li class="flex items-center justify-between border-b border-gray-100 pb-2 last:border-0 dark:border-gray-800">
                            <span>{{ $row['name'] }}</span>
                            <span class="text-gray-400">{{ $row['total'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Occupation par succursale')">
            @if ($this->overview['branch_occupancy']->isEmpty())
                <x-ui.empty-state :title="__('Aucune donnée.')" />
            @else
                <div
                    x-data
                    x-init="renderStackedBarChart($el, {
                        categories: @js($this->overview['branch_occupancy']->pluck('name')),
                        seriesData: [
                            @js($this->overview['branch_occupancy']->pluck('borrowed_copies')),
                            @js($this->overview['branch_occupancy']->map(fn ($row) => $row['total_copies'] - $row['borrowed_copies'])),
                        ],
                        seriesNames: [@js(__('Empruntés')), @js(__('Disponibles'))],
                    })"
                ></div>

                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($this->overview['branch_occupancy'] as $row)
                        <li class="flex items-center justify-between border-b border-gray-100 pb-2 last:border-0 dark:border-gray-800">
                            <span>{{ $row['name'] }}</span>
                            <span class="text-gray-400">{{ $row['borrowed_copies'] }} / {{ $row['total_copies'] }} {{ __('empruntés') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    <x-ui.card :title="__('Statistiques par succursale')" class="mt-6">
        @if ($this->overview['branch_stats']->isEmpty())
            <x-ui.empty-state :title="__('Aucune donnée.')" />
        @else
            <x-ui.table>
                <x-slot:head>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Succursale') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Exemplaires') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Disponibles') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Retards') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Réservations en attente') }}</th>
                </x-slot:head>

                @foreach ($this->overview['branch_stats'] as $row)
                    <tr wire:key="branch-stat-{{ $loop->index }}">
                        <td class="px-4 py-3 text-sm font-medium">{{ $row['name'] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $row['total_copies'] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $row['available_copies'] }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if ($row['overdue_borrowings'] > 0)
                                <x-ui.badge variant="danger">{{ $row['overdue_borrowings'] }}</x-ui.badge>
                            @else
                                <span class="text-gray-400">0</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $row['pending_reservations'] }}</td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="space-y-3 md:hidden">
                @foreach ($this->overview['branch_stats'] as $row)
                    <x-ui.mobile-row wire:key="branch-stat-mobile-{{ $loop->index }}">
                        <p class="font-medium">{{ $row['name'] }}</p>
                        <x-ui.mobile-field :label="__('Exemplaires')">{{ $row['total_copies'] }}</x-ui.mobile-field>
                        <x-ui.mobile-field :label="__('Disponibles')">{{ $row['available_copies'] }}</x-ui.mobile-field>
                        <x-ui.mobile-field :label="__('Retards')">{{ $row['overdue_borrowings'] }}</x-ui.mobile-field>
                        <x-ui.mobile-field :label="__('Réservations en attente')">{{ $row['pending_reservations'] }}</x-ui.mobile-field>
                    </x-ui.mobile-row>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    @can('penalties.manage')
        <x-ui.card :title="__('Export comptable')" class="mt-6">
            <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                {{ __('Exportez les pénalités encaissées et les abonnements souscrits sur une période donnée.') }}
            </p>

            <form wire:submit="exportAccounting" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <x-ui.input wire:model="accountingFrom" id="accountingFrom" type="date" :label="__('Du')" />
                </div>
                <div class="flex-1">
                    <x-ui.input wire:model="accountingTo" id="accountingTo" type="date" :label="__('Au')" />
                </div>
                <x-ui.button type="submit" variant="secondary" wire:loading.attr="disabled">
                    {{ __('Exporter CSV') }}
                </x-ui.button>
            </form>
        </x-ui.card>
    @endcan
</div>
