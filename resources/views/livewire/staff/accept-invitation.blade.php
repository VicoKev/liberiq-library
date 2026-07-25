<div>
    @if (! $isValid)
        <div class="text-center">
            <h1 class="mb-2 text-xl font-semibold">{{ __('Invitation invalide') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ __('Ce lien d’invitation est invalide, a déjà été utilisé, ou a expiré.') }}
            </p>
            <x-ui.button :href="route('login')" variant="secondary" class="mt-6">{{ __('Retour à la connexion') }}</x-ui.button>
        </div>
    @else
        <h1 class="mb-2 text-xl font-semibold">{{ __('Rejoindre :app', ['app' => config('app.name')]) }}</h1>
        <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
            {{ __('Vous avez été invité(e) en tant que :role. Créez votre mot de passe pour activer votre compte.', ['role' => $invitation->role]) }}
        </p>

        <form wire:submit="accept" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input wire:model="firstName" id="firstName" type="text" autocomplete="given-name" :label="__('Prénom')" required />
                <x-ui.input wire:model="lastName" id="lastName" type="text" autocomplete="family-name" :label="__('Nom')" required />
            </div>

            <x-ui.input :value="$invitation->email" type="email" :label="__('E-mail')" disabled />

            <x-ui.input wire:model="password" id="password" type="password" autocomplete="new-password" :label="__('Mot de passe')" required />

            <x-ui.input wire:model="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password" :label="__('Confirmer le mot de passe')" required />

            @error('invitation') <p class="text-sm text-danger">{{ $message }}</p> @enderror

            <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" class="w-full">
                {{ __('Activer mon compte') }}
            </x-ui.button>
        </form>
    @endif
</div>
