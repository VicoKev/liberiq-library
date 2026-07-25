@props(['title', 'description' => null, 'icon' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-4 py-12 text-center']) }}>
    @if ($icon)
        <div class="mb-4 rounded-full bg-gray-100 p-3 text-gray-400 dark:bg-gray-800 dark:text-gray-500">
            {{ $icon }}
        </div>
    @endif

    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $title }}</p>

    @if ($description)
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="mt-4">{{ $actions }}</div>
    @endisset
</div>
