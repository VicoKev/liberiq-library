@props(['align' => 'right', 'width' => '56'])

@php
    $alignment = $align === 'left' ? 'start-0' : 'end-0';
    $widths = ['48' => 'w-48', '56' => 'w-56', '72' => 'w-72'];
@endphp

<div x-data="{ open: false }" x-on:keydown.escape.window="open = false" class="relative" {{ $attributes }}>
    <div x-on:click="open = !open">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-on:click.outside="open = false"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        role="menu"
        class="absolute {{ $alignment }} z-40 mt-2 {{ $widths[$width] }} rounded-md border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-800"
        style="display: none;"
        x-cloak
    >
        {{ $content }}
    </div>
</div>
