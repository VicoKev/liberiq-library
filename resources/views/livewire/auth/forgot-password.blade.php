<div>
    <h1 class="mb-2 text-xl font-semibold">{{ __('Mot de passe oublié') }}</h1>
    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
        {{ __('Indiquez votre e-mail et nous vous enverrons un lien de réinitialisation.') }}
    </p>

    <form wire:submit="sendResetLink" class="space-y-4">
        <x-ui.input wire:model="email" id="email" type="email" autocomplete="email" :label="__('E-mail')" required />

        <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" class="w-full">
            {{ __('Envoyer le lien') }}
        </x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
        <a href="{{ route('login') }}" class="font-medium text-gray-900 hover:underline dark:text-white">{{ __('Retour à la connexion') }}</a>
    </p>
</div>
