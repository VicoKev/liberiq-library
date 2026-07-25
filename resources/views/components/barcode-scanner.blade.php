{{--
    Camera-based barcode scanner: a button that opens a modal with a live camera feed and writes
    the decoded value straight into the given Livewire property — exactly as if it had been typed
    by hand, so every existing lookup/validation still runs unchanged. Manual entry stays available
    right next to it; not every environment has a usable camera or a readable barcode.
--}}
@props(['wire'])

<span
    x-data="{
        open: false,
        error: null,
        controls: null,
        async start() {
            this.error = null;
            this.open = true;
            await $nextTick();
            try {
                this.controls = await startBarcodeScanner($refs.scannerVideo, {
                    onDetect: (code) => {
                        $wire.set('{{ $wire }}', code);
                        this.stop();
                    },
                });
            } catch (e) {
                this.error = e.name === 'NotAllowedError'
                    ? @js(__("Accès à la caméra refusé. Autorisez-le dans les réglages du navigateur."))
                    : @js(__("Impossible d'accéder à la caméra."));
            }
        },
        stop() {
            this.controls?.stop();
            this.controls = null;
            this.open = false;
        },
    }"
    x-on:keydown.escape.window="if (open) stop()"
    class="contents"
>
    <button
        type="button"
        x-on:click="start"
        class="inline-flex items-center justify-center gap-2 rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
        :aria-label="@js(__('Scanner un code-barres'))"
    >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.174C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.174 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
        </svg>
    </button>

    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            x-trap.inert.noscroll="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-gray-900/70" x-on:click="stop"></div>

            <div class="relative w-full max-w-sm rounded-lg bg-white p-4 shadow-xl dark:bg-gray-900">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-semibold">{{ __('Scanner un code-barres') }}</h2>
                    <button type="button" x-on:click="stop" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="{{ __('Fermer') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <template x-if="error">
                    <p class="rounded-md bg-danger-light px-3 py-2 text-sm text-danger" x-text="error"></p>
                </template>

                <video x-ref="scannerVideo" x-show="!error" class="aspect-square w-full rounded-md bg-black object-cover" muted playsinline></video>

                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ __('Visez le code-barres avec la caméra.') }}</p>
            </div>
        </div>
    </template>
</span>
