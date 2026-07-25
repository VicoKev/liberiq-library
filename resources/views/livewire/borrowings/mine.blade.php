<div>
    <div class="mb-4 max-w-xs">
        <x-ui.select wire:model.live="statusFilter" name="statusFilter">
            <option value="all">{{ __('Tous') }}</option>
            <option value="active">{{ __('En cours') }}</option>
            <option value="extended">{{ __('Prolongés') }}</option>
            <option value="overdue">{{ __('En retard') }}</option>
            <option value="returned">{{ __('Retournés') }}</option>
        </x-ui.select>
    </div>

    <x-ui.table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Ouvrage') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Emprunté le') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Échéance') }}</th>
            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Statut') }}</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>

        @forelse ($borrowings as $borrowing)
            <tr wire:key="borrowing-{{ $borrowing->id }}">
                <td class="px-4 py-3 text-sm font-medium">{{ $borrowing->copy->book->title }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">{{ $borrowing->borrowed_at->format('d/m/Y') }}</td>
                <td class="px-4 py-3 text-sm text-gray-500">
                    {{ $borrowing->returned_at?->format('d/m/Y') ?? $borrowing->due_at->format('d/m/Y') }}
                </td>
                <td class="px-4 py-3 text-sm">
                    <x-ui.badge :variant="match ($borrowing->status) {
                        App\Enums\BorrowingStatus::OVERDUE => 'danger',
                        App\Enums\BorrowingStatus::RETURNED => 'neutral',
                        default => 'success',
                    }">{{ $borrowing->status->label() }}</x-ui.badge>
                </td>
                <td class="px-4 py-3 text-right text-sm">
                    @if ($borrowing->can_extend)
                        <x-ui.button variant="ghost" size="sm" wire:click="renew('{{ $borrowing->id }}')">
                            {{ __('Prolonger') }}
                        </x-ui.button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-ui.empty-state :title="__('Aucun emprunt pour le moment.')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="space-y-3 md:hidden">
        @forelse ($borrowings as $borrowing)
            <x-ui.mobile-row wire:key="borrowing-mobile-{{ $borrowing->id }}">
                <div class="flex items-center justify-between">
                    <p class="font-medium">{{ $borrowing->copy->book->title }}</p>
                    <x-ui.badge :variant="match ($borrowing->status) {
                        App\Enums\BorrowingStatus::OVERDUE => 'danger',
                        App\Enums\BorrowingStatus::RETURNED => 'neutral',
                        default => 'success',
                    }">{{ $borrowing->status->label() }}</x-ui.badge>
                </div>
                <x-ui.mobile-field :label="__('Emprunté le')">{{ $borrowing->borrowed_at->format('d/m/Y') }}</x-ui.mobile-field>
                <x-ui.mobile-field :label="__('Échéance')">
                    {{ $borrowing->returned_at?->format('d/m/Y') ?? $borrowing->due_at->format('d/m/Y') }}
                </x-ui.mobile-field>
                @if ($borrowing->can_extend)
                    <div class="pt-2">
                        <x-ui.button variant="ghost" size="sm" wire:click="renew('{{ $borrowing->id }}')">
                            {{ __('Prolonger') }}
                        </x-ui.button>
                    </div>
                @endif
            </x-ui.mobile-row>
        @empty
            <x-ui.empty-state :title="__('Aucun emprunt pour le moment.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $borrowings->links() }}
    </div>
</div>
