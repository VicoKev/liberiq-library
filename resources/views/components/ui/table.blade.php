{{-- Desktop table shell. Pair with a `md:hidden` stacked list (see resources/views/components/ui/mobile-row.blade.php) for small screens. --}}
<div {{ $attributes->merge(['class' => 'hidden overflow-x-auto rounded-lg border border-gray-200 md:block dark:border-gray-800']) }}>
    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
        <thead class="bg-gray-50 dark:bg-gray-900">
            <tr>
                {{ $head }}
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
            {{ $slot }}
        </tbody>
    </table>
</div>
