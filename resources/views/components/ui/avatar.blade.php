@props(['name' => '', 'src' => null, 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'size-8 text-xs',
        'md' => 'size-10 text-sm',
        'lg' => 'size-14 text-base',
    ];

    $initials = collect(explode(' ', trim($name)))
        ->filter()
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" {{ $attributes->merge(['class' => 'rounded-full object-cover '.$sizes[$size]]) }} />
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center rounded-full bg-brand-light font-semibold text-brand dark:bg-indigo-950 dark:text-indigo-300 '.$sizes[$size]]) }}>
        {{ $initials }}
    </span>
@endif
