@props(['label', 'value', 'valueClass' => 'text-gray-900 dark:text-white', 'trend' => null, 'trendDirection' => 'up', 'icon' => null])

@php
    $accent = match (true) {
        str_contains($valueClass, 'danger') => ['from-danger', 'to-rose-400', 'bg-danger/10'],
        str_contains($valueClass, 'success') => ['from-success', 'to-emerald-400', 'bg-success/10'],
        str_contains($valueClass, 'warning') => ['from-warning', 'to-amber-400', 'bg-warning/10'],
        str_contains($valueClass, 'info') => ['from-info', 'to-sky-400', 'bg-info/10'],
        default => ['from-brand', 'to-brand-glow', 'bg-brand/10'],
    };
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-lg border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-gray-900']) }}>
    <span class="absolute inset-x-0 top-0 h-0.5 bg-linear-to-r {{ $accent[0] }} {{ $accent[1] }}"></span>
    <span class="pointer-events-none absolute -right-6 -top-6 size-20 rounded-full {{ $accent[2] }} blur-2xl"></span>

    <div class="relative flex items-start justify-between">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $label }}</p>

        @if ($icon)
            <span class="rounded-md bg-brand-light p-2 text-brand dark:bg-indigo-950 dark:text-indigo-300">
                {{ $icon }}
            </span>
        @endif
    </div>

    <p class="mt-2 text-2xl font-semibold {{ $valueClass }}">{{ $value }}</p>

    @if ($trend !== null)
        <p @class([
            'mt-1 flex items-center gap-1 text-xs font-medium',
            'text-success' => $trendDirection === 'up',
            'text-danger' => $trendDirection === 'down',
        ])>
            <span aria-hidden="true">{{ $trendDirection === 'up' ? '↑' : '↓' }}</span>
            {{ $trend }}
        </p>
    @endif
</div>
