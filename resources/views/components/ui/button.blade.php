@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'bg-linear-to-b from-indigo-500 to-brand text-white shadow-sm hover:from-indigo-500 hover:to-brand-hover focus-visible:outline-brand',
        'secondary' => 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700',
        'danger' => 'bg-linear-to-b from-rose-500 to-danger text-white shadow-sm hover:to-rose-700 focus-visible:outline-danger',
        'success' => 'bg-linear-to-b from-emerald-500 to-success text-white shadow-sm hover:to-emerald-700 focus-visible:outline-success',
        'ghost' => 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2 text-sm',
        'lg' => 'px-5 py-2.5 text-sm',
    ];
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-md font-medium transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '.$variants[$variant].' '.$sizes[$size]]) }}
    >
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-md font-medium transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '.$variants[$variant].' '.$sizes[$size]]) }}
    >
        {{ $slot }}
    </button>
@endif
