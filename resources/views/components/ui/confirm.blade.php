@props(['wire', 'message', 'variant' => 'danger', 'confirmLabel' => null])

@php
    // A confirm dialog can appear many times on the same page (one per table row), so the
    // message id must be unique per instance to keep aria-describedby valid.
    $messageId = 'confirm-message-'.Str::random(8);
@endphp

<span x-data="{ open: false }" class="contents">
    <span x-on:click="open = true" class="contents">
        {{ $slot }}
    </span>

    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            x-trap.inert.noscroll="open"
            x-on:keydown.escape.window="open = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="alertdialog"
            aria-modal="true"
            aria-describedby="{{ $messageId }}"
        >
            <div
                x-show="open"
                x-transition.opacity
                x-on:click="open = false"
                class="fixed inset-0 bg-gray-900/50"
            ></div>

            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="relative w-full max-w-sm rounded-lg bg-white p-6 shadow-xl dark:bg-gray-900"
            >
                <p id="{{ $messageId }}" class="text-sm text-gray-700 dark:text-gray-200">{{ $message }}</p>

                <div class="mt-5 flex justify-end gap-3">
                    <x-ui.button type="button" variant="ghost" x-on:click="open = false">
                        {{ __('Annuler') }}
                    </x-ui.button>
                    <x-ui.button type="button" :variant="$variant" x-on:click="open = false; $wire.{{ $wire }}">
                        {{ $confirmLabel ?? __('Confirmer') }}
                    </x-ui.button>
                </div>
            </div>
        </div>
    </template>
</span>
