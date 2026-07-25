<div>
    <div class="mb-6 flex gap-2 border-b border-gray-200 dark:border-gray-800">
        <button type="button" wire:click="switchMode('borrow')"
            @class(['border-b-2 px-4 py-2 text-sm font-medium', 'border-gray-900 dark:border-white' => $mode === 'borrow', 'border-transparent text-gray-500' => $mode !== 'borrow'])>
            {{ __('Emprunt') }}
        </button>
        <button type="button" wire:click="switchMode('return')"
            @class(['border-b-2 px-4 py-2 text-sm font-medium', 'border-gray-900 dark:border-white' => $mode === 'return', 'border-transparent text-gray-500' => $mode !== 'return'])>
            {{ __('Retour rapide') }}
        </button>
    </div>

    @if ($mode === 'borrow')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-ui.card :title="__('Membre')">
                @if (! $this->member)
                    <form wire:submit="findMember" class="flex gap-2">
                        <x-ui.input wire:model="memberEmail" type="email" placeholder="{{ __('E-mail du membre') }}" class="flex-1" />
                        <x-ui.button type="submit">{{ __('Rechercher') }}</x-ui.button>
                    </form>
                @else
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="font-medium">{{ $this->member->full_name }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $this->member->email }}</p>
                            <div class="mt-2 flex gap-2">
                                @if ($this->member->is_kyc_approved)
                                    <x-ui.badge variant="success">{{ __('KYC approuvé') }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="danger">{{ __('KYC non approuvé') }}</x-ui.badge>
                                @endif
                                <x-ui.badge variant="neutral">{{ $this->member->status->label() }}</x-ui.badge>
                            </div>
                        </div>
                        <button type="button" wire:click="forgetMember" class="text-sm text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Changer') }}</button>
                    </div>

                    @if ($this->memberActiveBorrowings->isNotEmpty())
                        <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                            <p class="mb-2 text-xs font-semibold uppercase text-gray-500">{{ __('Emprunts en cours') }}</p>
                            <ul class="space-y-2">
                                @foreach ($this->memberActiveBorrowings as $borrowing)
                                    <li class="flex items-center justify-between text-sm">
                                        <span>{{ $borrowing->copy->book->title }} <span class="text-gray-400">({{ $borrowing->due_at->format('d/m/Y') }})</span></span>
                                        @can('extend', $borrowing)
                                            @if ($borrowing->can_extend)
                                                <button type="button" wire:click="extendBorrowing('{{ $borrowing->id }}')" class="text-xs text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Prolonger') }}</button>
                                            @endif
                                        @endcan
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($this->memberReservations->isNotEmpty())
                        <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                            <p class="mb-2 text-xs font-semibold uppercase text-gray-500">{{ __('Réservations') }}</p>
                            <ul class="space-y-2">
                                @foreach ($this->memberReservations as $reservation)
                                    <li class="flex items-center justify-between text-sm">
                                        <span>
                                            {{ $reservation->book->title }}
                                            @if ($reservation->status === App\Enums\ReservationStatus::READY)
                                                <x-ui.badge variant="success" class="ml-1">{{ __('Prête (scanner pour retirer)') }}</x-ui.badge>
                                            @else
                                                <span class="ml-1 text-xs text-gray-400">{{ __('En attente') }}</span>
                                            @endif
                                        </span>
                                        @can('cancel', $reservation)
                                            <x-ui.confirm wire="cancelReservation('{{ $reservation->id }}')" :message="__('Annuler cette réservation ?')" :confirmLabel="__('Annuler')">
                                                <button type="button" class="text-xs text-danger hover:underline">{{ __('Annuler') }}</button>
                                            </x-ui.confirm>
                                        @endcan
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <p class="mb-2 text-xs font-semibold uppercase text-gray-500">{{ __('Réserver un ouvrage') }}</p>
                        <div class="space-y-2">
                            <x-ui.input wire:model.live.debounce.300ms="reserveBookQuery" type="text" placeholder="{{ __('Titre de l’ouvrage…') }}" />

                            <x-ui.select wire:model="reserveBranchId" name="reserveBranchId">
                                <option value="">{{ __('Succursale de retrait…') }}</option>
                                @foreach ($this->branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </x-ui.select>

                            @if ($this->reserveBookResults->isNotEmpty())
                                <ul class="divide-y divide-gray-100 rounded-md border border-gray-200 dark:divide-gray-800 dark:border-gray-700">
                                    @foreach ($this->reserveBookResults as $book)
                                        <li class="flex items-center justify-between px-3 py-2 text-sm">
                                            <span>{{ $book->title }}</span>
                                            <button type="button" wire:click="reserveBook('{{ $book->id }}')" class="text-xs text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Réserver') }}</button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>

                    @if ($this->memberPenalties->isNotEmpty())
                        <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                            <p class="mb-2 text-xs font-semibold uppercase text-gray-500">{{ __('Pénalités impayées') }}</p>
                            <ul class="space-y-2">
                                @foreach ($this->memberPenalties as $penalty)
                                    <li class="text-sm">
                                        <div class="flex items-center justify-between">
                                            <span>{{ $penalty->type->label() }} — {{ number_format((float) $penalty->amount, 0, ',', ' ') }} {{ config('circulation.penalty.currency') }}</span>
                                            @can('pay', $penalty)
                                                <span class="flex gap-2 text-xs">
                                                    <button type="button" wire:click="payPenalty('{{ $penalty->id }}')" class="text-success hover:underline">{{ __('Encaisser') }}</button>
                                                    <button type="button" wire:click="startWaivingPenalty('{{ $penalty->id }}')" class="text-gray-500 hover:text-gray-900 dark:hover:text-white">{{ __('Remettre') }}</button>
                                                </span>
                                            @endcan
                                        </div>

                                        @if ($waivingPenaltyId === $penalty->id)
                                            <div class="mt-2 flex gap-2">
                                                <x-ui.input wire:model="waiveReason" type="text" placeholder="{{ __('Motif de la remise') }}" class="flex-1" />
                                                <x-ui.button size="sm" wire:click="confirmWaivePenalty">{{ __('Confirmer') }}</x-ui.button>
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif
            </x-ui.card>

            <x-ui.card :title="__('Exemplaires à emprunter')">
                <form wire:submit="addToCart" class="flex gap-2">
                    <x-ui.input wire:model="copyBarcode" type="text" placeholder="{{ __('Code-barres exemplaire') }}" :disabled="! $this->member" class="flex-1 font-mono" />
                    <x-barcode-scanner wire="copyBarcode" />
                    <x-ui.button type="submit" :disabled="! $this->member">{{ __('Ajouter') }}</x-ui.button>
                </form>

                <ul class="mt-4 space-y-2">
                    @forelse ($this->cartCopies as $copy)
                        <li wire:key="cart-{{ $copy->id }}" class="flex items-center justify-between rounded-md bg-gray-50 px-3 py-2 text-sm dark:bg-gray-800">
                            <span>
                                {{ $copy->book->title }} <span class="font-mono text-xs text-gray-400">{{ $copy->barcode }}</span>
                                @if (isset($cartReservations[$copy->id]))
                                    <x-ui.badge variant="info" class="ml-1">{{ __('Réservation') }}</x-ui.badge>
                                @endif
                            </span>
                            <button type="button" wire:click="removeFromCart('{{ $copy->id }}')" class="text-danger hover:underline">{{ __('Retirer') }}</button>
                        </li>
                    @empty
                        <li>
                            <x-ui.empty-state :title="__('Aucun exemplaire ajouté.')" />
                        </li>
                    @endforelse
                </ul>

                @if ($this->cartCopies->isNotEmpty())
                    <x-ui.button wire:click="confirmBorrowings" class="mt-4 w-full">
                        {{ __('Valider les emprunts') }}
                    </x-ui.button>
                @endif
            </x-ui.card>
        </div>
    @else
        <x-ui.card :title="__('Retour rapide')" class="max-w-lg">
            <form wire:submit="processReturn" class="flex gap-2">
                <x-ui.input wire:model="returnBarcode" type="text" placeholder="{{ __('Code-barres exemplaire') }}" class="flex-1 font-mono" />
                <x-barcode-scanner wire="returnBarcode" />
                <x-ui.button type="submit">{{ __('Retourner') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</div>
