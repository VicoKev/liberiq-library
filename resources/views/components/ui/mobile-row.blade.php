{{-- One stacked card for a table row on small screens. Use inside a `md:hidden` wrapper alongside <x-ui.table>. --}}
<div {{ $attributes->merge(['class' => 'space-y-2 rounded-lg border border-gray-200 p-4 dark:border-gray-800']) }}>
    {{ $slot }}
</div>
