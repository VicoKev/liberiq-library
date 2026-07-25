@props(['label' => null, 'name' => null, 'type' => 'text', 'error' => null, 'hint' => null, 'required' => false])

@php
    $inputName = $name ?? $attributes->whereStartsWith('wire:model')->first() ?? $attributes->get('id');
    $errorMessage = $error ?? ($inputName ? $errors->first($inputName) : null);
    $isPassword = $type === 'password';
    $inputId = $attributes->get('id') ?? ($inputName ? Str::slug($inputName) : null);

    $baseClasses = 'block w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 shadow-sm transition '
        .'placeholder:text-gray-400 focus:outline-none focus:ring-2 '
        .'dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-500';

    $stateClasses = $errorMessage
        ? 'border-danger focus:border-danger focus:ring-danger/20'
        : 'border-gray-300 focus:border-brand focus:ring-brand/20 dark:border-gray-700';
@endphp

<div>
    @if ($label)
        <label @if ($inputId) for="{{ $inputId }}" @endif class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div @if ($isPassword) x-data="{ show: false }" @endif class="relative">
        <input
            @if ($inputId) id="{{ $inputId }}" @endif
            @if ($isPassword)
                :type="show ? 'text' : 'password'"
            @else
                type="{{ $type }}"
            @endif
            {{ $attributes->except(['id'])->merge(['class' => "{$baseClasses} {$stateClasses}".($isPassword ? ' pr-10' : '')]) }}
        />

        @if ($isPassword)
            <button
                type="button"
                x-on:click="show = !show"
                class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                :aria-label="show ? @js(__('Masquer le mot de passe')) : @js(__('Afficher le mot de passe'))"
            >
                <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <svg x-show="show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4" style="display: none;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
            </button>
        @endif
    </div>

    @if ($errorMessage)
        <p class="mt-1 text-sm text-danger">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    @endif
</div>
