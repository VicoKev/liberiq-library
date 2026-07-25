<div>
    <h1 class="mb-2 text-xl font-semibold">{{ __('Vérifiez votre e-mail') }}</h1>
    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
        {{ __('Nous avons envoyé un code à 6 chiffres à :email.', ['email' => auth()->user()->email]) }}
    </p>

    <form wire:submit="verify" class="space-y-4">
        <x-ui.input
            wire:model="code"
            id="code"
            type="text"
            inputmode="numeric"
            maxlength="6"
            autocomplete="one-time-code"
            :label="__('Code de vérification')"
            required
            class="text-center text-lg tracking-[0.5em]"
        />

        <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" class="w-full">
            {{ __('Vérifier') }}
        </x-ui.button>
    </form>

    <div
        x-data="{
            seconds: {{ $resendCooldownSeconds }},
            tick() {
                if (this.seconds > 0) {
                    setTimeout(() => { this.seconds--; this.tick(); }, 1000);
                }
            },
        }"
        x-init="tick()"
        x-on:otp-resent.window="seconds = 60; tick()"
    >
        <x-ui.button
            type="button"
            variant="ghost"
            wire:click="resend"
            x-bind:disabled="seconds > 0"
            class="mt-4 w-full"
        >
            <span x-show="seconds === 0">{{ __('Renvoyer le code') }}</span>
            <span x-show="seconds > 0" x-text="'{{ __('Renvoyer le code dans') }} ' + seconds + 's'"></span>
        </x-ui.button>
    </div>
</div>
