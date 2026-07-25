<div>
    <h1 class="mb-6 text-xl font-semibold">{{ __('Connexion') }}</h1>

    <form wire:submit="authenticate" class="space-y-4">
        <x-ui.input wire:model="email" id="email" type="email" autocomplete="email" :label="__('E-mail')" required />

        <div>
            <div class="mb-1 flex items-center justify-between">
                <label for="password" class="block text-sm font-medium">
                    {{ __('Mot de passe') }}
                    <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-sm text-gray-500 hover:underline dark:text-gray-400">{{ __('Mot de passe oublié ?') }}</a>
            </div>
            <x-ui.input wire:model="password" id="password" type="password" autocomplete="current-password" />
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input wire:model="remember" type="checkbox" class="rounded border-gray-300 text-brand focus:ring-brand/20 dark:border-gray-700 dark:bg-gray-800" />
            {{ __('Se souvenir de moi') }}
        </label>

        <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" class="w-full">
            {{ __('Se connecter') }}
        </x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
        {{ __('Pas encore de compte ?') }}
        <a href="{{ route('register') }}" class="font-medium text-gray-900 hover:underline dark:text-white">{{ __("S'inscrire") }}</a>
    </p>
</div>
