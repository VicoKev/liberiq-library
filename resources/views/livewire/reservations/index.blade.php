<div>

    <div class="mb-4 max-w-xs">
        <x-ui.select wire:model.live="statusFilter" name="statusFilter">
            <option value="active">{{ __('En attente et prêtes') }}</option>
            <option value="pending">{{ __('En attente') }}</option>
            <option value="ready">{{ __('Prêtes au retrait') }}</option>
            <option value="fulfilled">{{ __('Retirées') }}</option>
            <option value="expired">{{ __('Expirées') }}</option>
            <option value="cancelled">{{ __('Annulées') }}</option>
            <option value="all">{{ __('Toutes') }}</option>
        </x-ui.select>
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Membre') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Ouvrage') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Succursale') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Demandée le') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Statut') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($reservations as $reservation)
            <tr wire:key="reservation-{{ $reservation->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $reservation->user->full_name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $reservation->book->title }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $reservation->branch->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $reservation->requested_at->format('d/m/Y') }}</td>
                <td class="px-4 py-3 text-sm">
                    <x-ui.badge :variant="match (true) {
                        $reservation->status === App\Enums\ReservationStatus::PENDING => 'info',
                        $reservation->status === App\Enums\ReservationStatus::READY => 'success',
                        $reservation->status === App\Enums\ReservationStatus::EXPIRED => 'danger',
                        default => 'neutral',
                    }">{{ $reservation->status->label() }}</x-ui.badge>
                </td>
                <td class="px-4 py-3 text-right text-sm">
                    @can('cancel', $reservation)
                        @if (in_array($reservation->status, [App\Enums\ReservationStatus::PENDING, App\Enums\ReservationStatus::READY], true))
                            <x-ui.confirm wire="cancel('{{ $reservation->id }}')" :message="__('Annuler cette réservation ?')" :confirmLabel="__('Annuler')">
                                <x-ui.button variant="danger" size="sm">{{ __('Annuler') }}</x-ui.button>
                            </x-ui.confirm>
                        @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-ui.empty-state :title="__('Aucune réservation.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($reservations as $reservation)
            <x-ui.mobile-row wire:key="reservation-mobile-{{ $reservation->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $reservation->user->full_name }}</p>
                    <x-ui.badge :variant="match (true) {
                        $reservation->status === App\Enums\ReservationStatus::PENDING => 'info',
                        $reservation->status === App\Enums\ReservationStatus::READY => 'success',
                        $reservation->status === App\Enums\ReservationStatus::EXPIRED => 'danger',
                        default => 'neutral',
                    }">{{ $reservation->status->label() }}</x-ui.badge>
                </div>
                <x-ui.mobile-field :label="__('Ouvrage')">{{ $reservation->book->title }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Succursale')">{{ $reservation->branch->name }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Demandée le')">{{ $reservation->requested_at->format('d/m/Y') }}</x-ui.mobile-field>
                @can('cancel', $reservation)
                    @if (in_array($reservation->status, [App\Enums\ReservationStatus::PENDING, App\Enums\ReservationStatus::READY], true))
                        <div class="pt-2">
                            <x-ui.confirm wire="cancel('{{ $reservation->id }}')" :message="__('Annuler cette réservation ?')" :confirmLabel="__('Annuler')">
                                <x-ui.button variant="danger" size="sm">{{ __('Annuler') }}</x-ui.button>
                            </x-ui.confirm>
                        </div>
                    @endif
                @endcan
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucune réservation.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $reservations->links() }}
    </div>
</div>
