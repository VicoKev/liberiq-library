@props(['href', 'active' => false, 'count' => 0])

<a
    {{ $attributes->merge(['href' => $href]) }}
    @if ($active) aria-current="page" @endif
    @class([
        'flex items-center justify-between rounded-md px-3 py-2 text-sm font-medium',
        'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-white' => $active,
        'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white' => ! $active,
    ])
>
    <span>{{ $slot }}</span>

    @if ($count > 0)
        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-danger px-1.5 py-0.5 text-xs font-semibold text-white">
            {{ $count > 99 ? '99+' : $count }}
        </span>
    @endif
</a>
