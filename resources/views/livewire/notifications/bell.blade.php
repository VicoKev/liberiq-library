<x-ui.dropdown align="right" width="72">
    <x-slot:trigger>
        <button type="button" class="relative flex size-9 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800" aria-label="{{ __('Notifications') }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
            </svg>

            @if ($this->unreadCount > 0)
                <span class="absolute -right-0.5 -top-0.5 flex size-4 items-center justify-center rounded-full bg-danger text-[10px] font-semibold text-white">
                    {{ $this->unreadCount > 9 ? '9+' : $this->unreadCount }}
                </span>
            @endif
        </button>
    </x-slot:trigger>

    <x-slot:content>
        <div class="flex items-center justify-between px-4 py-2">
            <p class="text-sm font-semibold">{{ __('Notifications') }}</p>

            @if ($this->unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="text-xs text-brand hover:underline">{{ __('Tout marquer comme lu') }}</button>
            @endif
        </div>

        <div class="max-h-80 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-700">
            @forelse ($this->recentNotifications as $notification)
                <button
                    type="button"
                    wire:click="markAsRead('{{ $notification->id }}')"
                    @class([
                        'block w-full px-4 py-3 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-700',
                        'bg-brand-light/40 dark:bg-indigo-950/40' => $notification->read_at === null,
                    ])
                >
                    <p class="font-medium text-gray-900 dark:text-white">
                        {{ $this->message($notification) }}
                    </p>
                    <p class="mt-0.5 text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</p>
                </button>
            @empty
                <p class="px-4 py-6 text-center text-sm text-gray-400">{{ __('Aucune notification.') }}</p>
            @endforelse
        </div>
    </x-slot:content>
</x-ui.dropdown>
