<div>
    <h1 class="mb-6 text-xl font-semibold">{{ __('Créer un compte') }}</h1>

    <form wire:submit="register" class="space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.input wire:model="firstName" id="firstName" type="text" autocomplete="given-name" :label="__('Prénom')" required />
            <x-ui.input wire:model="lastName" id="lastName" type="text" autocomplete="family-name" :label="__('Nom')" required />
        </div>

        <x-ui.input wire:model="email" id="email" type="email" autocomplete="email" :label="__('E-mail')" required />

        <x-ui.input wire:model="phone" id="phone" type="tel" autocomplete="tel" :label="__('Téléphone')" />

        @if ($this->branches->isNotEmpty())
            <x-ui.select wire:model="homeBranchId" id="homeBranchId" :label="__('Succursale de rattachement')">
                <option value="">{{ __('Aucune préférence') }}</option>
                @foreach ($this->branches as $branch)
                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                @endforeach
            </x-ui.select>
        @endif

        <x-ui.input wire:model="password" id="password" type="password" autocomplete="new-password" :label="__('Mot de passe')" required />

        <x-ui.input wire:model="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password" :label="__('Confirmer le mot de passe')" required />

        <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" class="w-full">
            <span wire:loading.remove>{{ __("S'inscrire") }}</span>
            <span wire:loading>{{ __('Création du compte…') }}</span>
        </x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
        {{ __('Déjà inscrit ?') }}
        <a href="{{ route('login') }}" class="font-medium text-gray-900 hover:underline dark:text-white">{{ __('Se connecter') }}</a>
    </p>
</div>
