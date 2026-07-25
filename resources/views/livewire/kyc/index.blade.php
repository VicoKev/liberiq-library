<div>

    <div class="space-y-4">
        @forelse ($kycVerifications as $kycVerification)
            <x-ui.card wire:key="kyc-{{ $kycVerification->id }}">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-medium">{{ $kycVerification->user->full_name }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $kycVerification->user->email }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Soumis le :date', ['date' => $kycVerification->created_at->format('d/m/Y')]) }}</p>
                    </div>
                    <div class="flex gap-2">
                        <x-ui.confirm
                            wire="approve('{{ $kycVerification->id }}')"
                            :message="__('Approuver ce dossier ?')"
                            variant="success"
                            :confirmLabel="__('Approuver')"
                        >
                            <button type="button" class="rounded-md bg-success-light px-3 py-1.5 text-sm font-medium text-success hover:opacity-80">
                                {{ __('Approuver') }}
                            </button>
                        </x-ui.confirm>
                        <button type="button" wire:click="startRejecting('{{ $kycVerification->id }}')"
                            class="rounded-md bg-danger-light px-3 py-1.5 text-sm font-medium text-danger hover:opacity-80">
                            {{ __('Rejeter') }}
                        </button>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <p class="mb-1 text-xs font-semibold uppercase text-gray-500">{{ __("Pièce d'identité (recto)") }}</p>
                        @if ($kycVerification->id_front_url)
                            <a href="{{ $kycVerification->id_front_url }}" target="_blank" rel="noopener">
                                <img src="{{ $kycVerification->id_front_url }}" alt="" class="aspect-video w-full rounded-md object-cover" />
                            </a>
                        @else
                            <div class="flex aspect-video w-full items-center justify-center rounded-md bg-gray-100 text-xs text-gray-400 dark:bg-gray-800">{{ __('Non fourni') }}</div>
                        @endif
                    </div>
                    <div>
                        <p class="mb-1 text-xs font-semibold uppercase text-gray-500">{{ __("Pièce d'identité (verso)") }}</p>
                        @if ($kycVerification->id_back_url)
                            <a href="{{ $kycVerification->id_back_url }}" target="_blank" rel="noopener">
                                <img src="{{ $kycVerification->id_back_url }}" alt="" class="aspect-video w-full rounded-md object-cover" />
                            </a>
                        @else
                            <div class="flex aspect-video w-full items-center justify-center rounded-md bg-gray-100 text-xs text-gray-400 dark:bg-gray-800">{{ __('Non fourni') }}</div>
                        @endif
                    </div>
                    <div>
                        <p class="mb-1 text-xs font-semibold uppercase text-gray-500">{{ __('Selfie') }}</p>
                        @if ($kycVerification->selfie_url)
                            <a href="{{ $kycVerification->selfie_url }}" target="_blank" rel="noopener">
                                <img src="{{ $kycVerification->selfie_url }}" alt="" class="aspect-video w-full rounded-md object-cover" />
                            </a>
                        @else
                            <div class="flex aspect-video w-full items-center justify-center rounded-md bg-gray-100 text-xs text-gray-400 dark:bg-gray-800">{{ __('Non fourni') }}</div>
                        @endif
                    </div>
                </div>

                @if ($rejectingId === $kycVerification->id)
                    <div class="mt-4 flex gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <x-ui.input wire:model="rejectionReason" type="text" placeholder="{{ __('Motif du rejet') }}" class="flex-1" />
                        <x-ui.button wire:click="confirmReject">{{ __('Confirmer le rejet') }}</x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.empty-state :title="__('Aucun dossier en attente de vérification.')" />
        @endforelse
    </div>

    <div class="mt-4">
        {{ $kycVerifications->links() }}
    </div>
</div>
