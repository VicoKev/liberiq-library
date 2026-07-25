<div class="mx-auto max-w-2xl">
    @if ($this->kycVerification?->is_approved)
        <x-ui.card>
            <x-ui.empty-state :title="__('Votre identité est vérifiée')" :description="__('Vous pouvez emprunter des ouvrages sans restriction liée au KYC.')" />
        </x-ui.card>
    @elseif ($this->kycVerification?->is_pending)
        <x-ui.card :title="__('Dossier en cours d\'examen')">
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('Votre dossier a été transmis au personnel de la bibliothèque et sera examiné prochainement.') }}</p>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <img src="{{ $this->kycVerification->id_front_url }}" alt="{{ __('Pièce d\'identité (recto)') }}" class="aspect-3/2 w-full rounded-md border border-gray-200 object-cover dark:border-gray-800" />
                <img src="{{ $this->kycVerification->id_back_url }}" alt="{{ __('Pièce d\'identité (verso)') }}" class="aspect-3/2 w-full rounded-md border border-gray-200 object-cover dark:border-gray-800" />
                <img src="{{ $this->kycVerification->selfie_url }}" alt="{{ __('Selfie') }}" class="aspect-3/2 w-full rounded-md border border-gray-200 object-cover dark:border-gray-800" />
            </div>
        </x-ui.card>
    @else
        <x-ui.card :title="__('Soumettre mes documents')">
            @if ($this->kycVerification?->is_rejected)
                <div class="mb-4 rounded-md border border-danger-light bg-danger-light px-4 py-3 text-sm text-danger dark:border-rose-900 dark:bg-rose-950 dark:text-rose-300">
                    <p class="font-medium">{{ __('Votre précédent dossier a été rejeté.') }}</p>
                    <p class="mt-1">{{ $this->kycVerification->rejection_reason }}</p>
                </div>
            @else
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">{{ __("Ces documents sont nécessaires pour emprunter des ouvrages. Ils seront examinés par le personnel de la bibliothèque.") }}</p>
            @endif

            <form wire:submit="submit" class="space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-ui.file-upload
                        wireModel="idFront"
                        :file="$idFront"
                        :label="__('Pièce d\'identité (recto)')"
                        :hint="__('Carte nationale, passeport ou permis.')"
                        required
                    />
                    <x-ui.file-upload
                        wireModel="idBack"
                        :file="$idBack"
                        :label="__('Pièce d\'identité (verso)')"
                        :hint="__('Face arrière du même document.')"
                        required
                    />
                    <x-ui.file-upload
                        wireModel="selfie"
                        :file="$selfie"
                        :label="__('Selfie')"
                        :hint="__('Visage bien visible, sans lunettes.')"
                        required
                    />
                </div>

                <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit" class="w-full">
                    <span wire:loading.remove wire:target="submit">{{ __('Envoyer mon dossier') }}</span>
                    <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                        <x-ui.spinner size="sm" />
                        {{ __('Envoi en cours…') }}
                    </span>
                </x-ui.button>
            </form>
        </x-ui.card>
    @endif
</div>
