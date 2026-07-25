@props(['show' => false, 'wireModel' => null, 'title' => null, 'maxWidth' => 'lg'])

@php
    $maxWidths = ['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-lg', 'xl' => 'max-w-xl', '2xl' => 'max-w-2xl'];
@endphp

@if ($show)
    <div
        x-data
        x-trap.inert.noscroll="true"
        x-on:keydown.escape.window="{{ $wireModel ? "\$wire.set('{$wireModel}', false)" : '' }}"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        @if ($title) aria-labelledby="modal-title-{{ $wireModel }}" @endif
    >
        <div
            class="fixed inset-0 bg-gray-900/50"
            @if ($wireModel) wire:click="$set('{{ $wireModel }}', false)" @endif
        ></div>

        <div {{ $attributes->merge(['class' => 'relative flex max-h-[90vh] w-full flex-col rounded-lg bg-white shadow-xl dark:bg-gray-900 '.$maxWidths[$maxWidth]]) }}>
            @if ($title)
                <div class="flex shrink-0 items-center justify-between px-6 pt-6 pb-4">
                    <h2 id="modal-title-{{ $wireModel }}" class="text-lg font-semibold text-gray-900 dark:text-white">{{ $title }}</h2>

                    @if ($wireModel)
                        <button type="button" wire:click="$set('{{ $wireModel }}', false)" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="{{ __('Fermer') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @endif
                </div>
            @endif

            <div class="min-h-0 overflow-y-auto px-6 pb-6 {{ $title ? '' : 'pt-6' }}">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
