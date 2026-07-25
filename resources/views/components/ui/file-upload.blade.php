@props(['wireModel', 'file' => null, 'label' => null, 'hint' => null, 'accept' => 'image/*', 'required' => false])

@php
    $inputId = Str::slug($wireModel);
    $errorMessage = $errors->first($wireModel);
@endphp

<div x-data="{ isDragging: false }">
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div
        x-on:click="$refs.{{ $inputId }}.click()"
        x-on:keydown.enter.prevent="$refs.{{ $inputId }}.click()"
        x-on:keydown.space.prevent="$refs.{{ $inputId }}.click()"
        x-on:dragover.prevent="isDragging = true"
        x-on:dragleave.prevent="isDragging = false"
        x-on:drop.prevent="isDragging = false; $refs.{{ $inputId }}.files = $event.dataTransfer.files; $refs.{{ $inputId }}.dispatchEvent(new Event('change'))"
        :class="isDragging ? 'border-brand bg-brand-light/40 dark:bg-indigo-950/40' : '{{ $errorMessage ? 'border-danger' : 'border-gray-300 dark:border-gray-700' }}'"
        class="relative flex aspect-4/3 cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-lg border-2 border-dashed px-3 py-4 text-center transition hover:border-brand hover:bg-brand-light/20 focus:outline-none focus:ring-2 focus:ring-brand/40 dark:hover:bg-indigo-950/20"
        role="button"
        tabindex="0"
        aria-label="{{ $label ?? __('Cliquez ou glissez-déposez un fichier') }}"
    >
        @if ($file)
            {{-- $file is a TemporaryUploadedFile: Livewire has already stored it server-side, so
            temporaryUrl() is a real, working preview — unlike a client-side blob URL, it survives
            the Livewire re-render/morph that follows every file upload. --}}
            <img src="{{ $file->temporaryUrl() }}" alt="{{ $file->getClientOriginalName() }}" class="absolute inset-0 h-full w-full object-cover" />
            <div class="absolute inset-x-0 bottom-0 truncate bg-gray-900/60 px-2 py-1 text-left text-xs text-white">{{ $file->getClientOriginalName() }}</div>
        @else
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-8 text-gray-400 dark:text-gray-600" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
            </svg>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Cliquez ou glissez-déposez') }}</p>
        @endif

        <div wire:loading wire:target="{{ $wireModel }}" class="absolute inset-0 flex items-center justify-center bg-white/80 dark:bg-gray-900/80">
            <x-ui.spinner class="text-brand" />
        </div>

        <input
            type="file"
            x-ref="{{ $inputId }}"
            id="{{ $inputId }}"
            wire:model="{{ $wireModel }}"
            accept="{{ $accept }}"
            class="hidden"
        />
    </div>

    @if ($errorMessage)
        <p class="mt-1 text-sm text-danger">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    @endif
</div>
