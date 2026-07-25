@props(['label' => null, 'name' => null, 'error' => null, 'hint' => null, 'required' => false])

@php
    $inputName = $name ?? $attributes->whereStartsWith('wire:model')->first() ?? $attributes->get('id');
    $errorMessage = $error ?? ($inputName ? $errors->first($inputName) : null);
    $inputId = $attributes->get('id') ?? ($inputName ? Str::slug($inputName) : null);

    $baseClasses = 'block w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 shadow-sm transition '
        .'focus:outline-none focus:ring-2 dark:bg-gray-800 dark:text-white';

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

    <select
        @if ($inputId) id="{{ $inputId }}" @endif
        {{ $attributes->except(['id'])->merge(['class' => "{$baseClasses} {$stateClasses}"]) }}
    >
        {{ $slot }}
    </select>

    @if ($errorMessage)
        <p class="mt-1 text-sm text-danger">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    @endif
</div>
