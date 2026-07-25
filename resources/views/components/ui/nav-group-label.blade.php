@props(['color' => 'gray'])

@php
    $dotClasses = [
        'orange' => 'bg-orange-500',
        'teal' => 'bg-teal-500',
        'violet' => 'bg-violet-500',
        'fuchsia' => 'bg-fuchsia-500',
    ][$color] ?? 'bg-gray-400';
@endphp

<p class="mt-4 mb-1 flex items-center gap-1.5 px-3 pb-1 text-xs font-semibold uppercase text-gray-400">
    <span class="size-1.5 rounded-full {{ $dotClasses }}"></span>
    {{ $slot }}
</p>
