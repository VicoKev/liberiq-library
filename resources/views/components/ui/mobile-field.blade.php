@props(['label'])

<div class="flex items-center justify-between gap-3 text-sm">
    <span class="text-xs font-medium uppercase text-gray-400">{{ $label }}</span>
    <span class="text-right text-gray-700 dark:text-gray-300">{{ $slot }}</span>
</div>
