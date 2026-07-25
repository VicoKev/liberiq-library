@props(['rating' => null, 'count' => null])

<div {{ $attributes->merge(['class' => 'flex items-center gap-1.5 text-xs']) }}>
    <div class="flex items-center text-warning" aria-hidden="true">
        @for ($i = 1; $i <= 5; $i++)
            <svg class="size-3.5" viewBox="0 0 24 24" fill="{{ $rating !== null && $i <= round($rating) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
            </svg>
        @endfor
    </div>

    <span class="text-gray-500 dark:text-gray-400">
        @if ($rating !== null)
            {{ number_format($rating, 1) }}@if ($count !== null) ({{ $count }})@endif
        @else
            {{ __('Aucun avis') }}
        @endif
    </span>
</div>
