<div>
    <p class="mb-6 text-gray-600 dark:text-gray-400">
        {{ __('Bienvenue, :name.', ['name' => auth()->user()->first_name]) }}
    </p>

    @if ($this->isStaff)
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <x-ui.stat-card :label="__('Emprunts en cours')" :value="$this->activeBorrowingsCount" />
            <x-ui.stat-card :label="__('En retard')" :value="$this->overdueBorrowingsCount" value-class="text-danger" />
            <x-ui.stat-card :label="__('Réservations prêtes')" :value="$this->readyReservationsCount" value-class="text-success" />

            @can('kyc.review')
                <x-ui.stat-card :label="__('KYC en attente')" :value="$this->pendingKycCount" value-class="text-info" />
            @endcan

            @can('penalties.manage')
                <x-ui.stat-card
                    :label="__('Pénalités impayées')"
                    :value="number_format($this->unpaidPenaltiesTotal, 0, ',', ' ').' '.config('circulation.penalty.currency')"
                    value-class="text-warning"
                />
            @endcan
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            @can('create', App\Models\Borrowing::class)
                <x-ui.button :href="route('circulation.desk')" variant="primary">{{ __('Poste de circulation') }}</x-ui.button>
            @endcan
            @can('viewAny', App\Models\Reservation::class)
                <x-ui.button :href="route('reservations.index')" variant="secondary">{{ __('Réservations') }}</x-ui.button>
            @endcan
            @can('reports.view')
                <x-ui.button :href="route('reports.index')" variant="secondary">{{ __('Statistiques') }}</x-ui.button>
            @endcan
        </div>

        @if ($this->borrowingsDueToday->isNotEmpty() || $this->overdueBorrowingsList->isNotEmpty() || $this->reservationsExpiringToday->isNotEmpty() || $this->pendingKycList->isNotEmpty())
            <h2 class="mt-8 mb-4 text-lg font-semibold">{{ __("À faire aujourd'hui") }}</h2>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @if ($this->borrowingsDueToday->isNotEmpty())
                    <x-ui.card :title="__('Échéances du jour')">
                        <ul class="space-y-1">
                            @foreach ($this->borrowingsDueToday as $borrowing)
                                <li class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-gray-800">
                                    <span>{{ $borrowing->user->first_name }} {{ $borrowing->user->last_name }} — {{ $borrowing->copy->book->title }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif

                @if ($this->overdueBorrowingsList->isNotEmpty())
                    <x-ui.card :title="__('Retards à relancer')">
                        <ul class="space-y-1">
                            @foreach ($this->overdueBorrowingsList as $borrowing)
                                <li class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-gray-800">
                                    <span>{{ $borrowing->user->first_name }} {{ $borrowing->user->last_name }} — {{ $borrowing->copy->book->title }}</span>
                                    <x-ui.badge variant="danger">{{ __(':days j', ['days' => $borrowing->days_overdue]) }}</x-ui.badge>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif

                @if ($this->reservationsExpiringToday->isNotEmpty())
                    <x-ui.card :title="__('Réservations à retirer aujourd\'hui')">
                        <ul class="space-y-1">
                            @foreach ($this->reservationsExpiringToday as $reservation)
                                <li class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-gray-800">
                                    <span>{{ $reservation->user->first_name }} {{ $reservation->user->last_name }} — {{ $reservation->book->title }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif

                @can('kyc.review')
                    @if ($this->pendingKycList->isNotEmpty())
                        <x-ui.card :title="__('Vérifications d\'identité en attente')">
                            <x-slot:actions>
                                <a href="{{ route('kyc.index') }}" class="text-sm font-medium text-brand hover:underline">
                                    {{ __('Voir tout') }}
                                </a>
                            </x-slot:actions>

                            <ul class="space-y-1">
                                @foreach ($this->pendingKycList as $kycVerification)
                                    <li class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-gray-800">
                                        <span>{{ $kycVerification->user->first_name }} {{ $kycVerification->user->last_name }}</span>
                                        <span class="text-gray-400">{{ $kycVerification->created_at->format('d/m/Y') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </x-ui.card>
                    @endif
                @endcan
            </div>
        @endif
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-ui.card :title="__('Mes emprunts en cours')">
                <x-slot:actions>
                    <a href="{{ route('borrowings.mine') }}" class="text-sm font-medium text-brand hover:underline">
                        {{ __('Voir tout') }}
                    </a>
                </x-slot:actions>

                @forelse ($this->myActiveBorrowings as $borrowing)
                    <div class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-gray-800">
                        <span>{{ $borrowing->copy->book->title }}</span>
                        <span class="text-gray-400">{{ $borrowing->due_at->format('d/m/Y') }}</span>
                    </div>
                @empty
                    <x-ui.empty-state :title="__('Aucun emprunt en cours.')" />
                @endforelse
            </x-ui.card>

            <x-ui.card :title="__('Mes réservations')">
                @forelse ($this->myReservations as $reservation)
                    <div class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-gray-800">
                        <span>{{ $reservation->book->title }}</span>
                        @if ($reservation->status === App\Enums\ReservationStatus::READY)
                            <x-ui.badge variant="success">{{ __('Prête') }}</x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral">
                                {{ __('En attente') }} · {{ __('position :position', ['position' => $reservation->queue_position]) }}
                            </x-ui.badge>
                        @endif
                    </div>
                @empty
                    <x-ui.empty-state :title="__('Aucune réservation.')" />
                @endforelse
            </x-ui.card>

            @if ($this->myUnpaidPenaltiesTotal > 0)
                <div class="rounded-lg border border-danger bg-danger-light p-4 text-sm text-danger lg:col-span-2">
                    {{ __('Vous avez :amount :currency de pénalités impayées.', [
                        'amount' => number_format($this->myUnpaidPenaltiesTotal, 0, ',', ' '),
                        'currency' => config('circulation.penalty.currency'),
                    ]) }}
                </div>
            @endif

            @if (! auth()->user()->is_kyc_approved)
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600 dark:border-gray-800 dark:bg-gray-800 dark:text-gray-300 lg:col-span-2">
                    {{ __("Votre vérification d'identité n'est pas encore approuvée. Rendez-vous à la bibliothèque pour la finaliser avant d'emprunter.") }}
                </div>
            @endif
        </div>
    @endif
</div>
