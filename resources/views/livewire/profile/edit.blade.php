<div class="mx-auto max-w-2xl space-y-6">
    <x-ui.card :title="__('Photo de profil')">
        <div class="flex items-center gap-4">
            <x-ui.avatar :name="auth()->user()->full_name" :src="auth()->user()->getFirstMediaUrl('avatar') ?: null" size="lg" />

            <form wire:submit="uploadAvatar" class="flex flex-1 items-center gap-3">
                <input type="file" wire:model="avatar" accept="image/*" class="block flex-1 text-sm" />

                <x-ui.button type="submit" size="sm" wire:loading.attr="disabled" wire:target="avatar,uploadAvatar">
                    <span wire:loading.remove wire:target="uploadAvatar">{{ __('Envoyer') }}</span>
                    <span wire:loading wire:target="uploadAvatar"><x-ui.spinner size="sm" /></span>
                </x-ui.button>
            </form>
        </div>
        @error('avatar') <p class="mt-2 text-sm text-danger">{{ $message }}</p> @enderror
    </x-ui.card>

    <x-ui.card :title="__('Informations personnelles')">
        <form wire:submit="updateProfile" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input wire:model="firstName" id="firstName" type="text" :label="__('Prénom')" required />
                <x-ui.input wire:model="lastName" id="lastName" type="text" :label="__('Nom')" required />
            </div>

            <x-ui.input wire:model="email" id="email" type="email" :label="__('E-mail')" required />

            <x-ui.input wire:model="phone" id="phone" type="text" :label="__('Téléphone')" />

            <div class="flex justify-end">
                <x-ui.button type="submit">{{ __('Enregistrer') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('Mot de passe')">
        <form wire:submit="updatePassword" class="space-y-4">
            <x-ui.input wire:model="currentPassword" id="currentPassword" type="password" autocomplete="current-password" :label="__('Mot de passe actuel')" required />

            <x-ui.input wire:model="password" id="password" type="password" autocomplete="new-password" :label="__('Nouveau mot de passe')" required />

            <x-ui.input wire:model="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password" :label="__('Confirmer le mot de passe')" required />

            <div class="flex justify-end">
                <x-ui.button type="submit">{{ __('Mettre à jour') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
