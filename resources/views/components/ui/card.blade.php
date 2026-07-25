@props(['title' => null, 'actions' => null])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900']) }}>
    @if ($title || $actions)
        <div class="flex items-center justify-between rounded-t-lg border-b border-gray-100 bg-linear-to-b from-gray-50/80 to-transparent px-5 py-4 dark:border-gray-800 dark:from-white/3">
            @if ($title)
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $title }}</h2>
            @endif

            @if ($actions)
                <div>{{ $actions }}</div>
            @endif
        </div>
    @endif

    <div class="p-5">
        {{ $slot }}
    </div>
</div>
