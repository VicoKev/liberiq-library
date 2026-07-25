<div>
    <h1 class="mb-6 text-xl font-semibold">{{ __('Réinitialiser le mot de passe') }}</h1>

    <form wire:submit="resetPassword" class="space-y-4">
        <x-ui.input wire:model="email" id="email" type="email" autocomplete="email" :label="__('E-mail')" required />

        <x-ui.input wire:model="password" id="password" type="password" autocomplete="new-password" :label="__('Nouveau mot de passe')" required />

        <x-ui.input wire:model="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password" :label="__('Confirmer le mot de passe')" required />

        <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" class="w-full">
            {{ __('Réinitialiser le mot de passe') }}
        </x-ui.button>
    </form>
</div>
