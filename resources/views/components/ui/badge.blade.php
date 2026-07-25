@props(['variant' => 'neutral'])

@php
    $variants = [
        'neutral' => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
        'brand' => 'bg-brand-light text-brand dark:bg-indigo-950 dark:text-indigo-300',
        'success' => 'bg-success-light text-success dark:bg-emerald-950 dark:text-emerald-300',
        'warning' => 'bg-warning-light text-warning dark:bg-amber-950 dark:text-amber-300',
        'danger' => 'bg-danger-light text-danger dark:bg-rose-950 dark:text-rose-300',
        'info' => 'bg-info-light text-info dark:bg-sky-950 dark:text-sky-300',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium '.$variants[$variant]]) }}>
    {{ $slot }}
</span>
