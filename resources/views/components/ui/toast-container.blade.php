@php
    $variants = [
        'success' => 'border-success bg-success-light text-success dark:bg-emerald-950 dark:text-emerald-300',
        'error' => 'border-danger bg-danger-light text-danger dark:bg-rose-950 dark:text-rose-300',
        'warning' => 'border-warning bg-warning-light text-warning dark:bg-amber-950 dark:text-amber-300',
        'info' => 'border-info bg-info-light text-info dark:bg-sky-950 dark:text-sky-300',
    ];
@endphp

<div
    x-data="{
        toasts: [],
        push(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message, type });
            setTimeout(() => this.remove(id), 5000);
        },
        remove(id) {
            this.toasts = this.toasts.filter((toast) => toast.id !== id);
        },
    }"
    x-on:toast.window="push($event.detail.message, $event.detail.type)"
    @if (session('status'))
        x-init="push(@js(session('status')), 'success')"
    @endif
    role="status"
    aria-live="polite"
    class="fixed bottom-4 right-4 z-50 flex w-full max-w-sm flex-col gap-2"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="flex items-start justify-between gap-3 rounded-md border-l-4 bg-white p-4 text-sm shadow-lg dark:bg-gray-900"
            :class="{
                @foreach ($variants as $type => $classes)
                    '{{ $classes }}': toast.type === '{{ $type }}',
                @endforeach
            }"
        >
            <span x-text="toast.message"></span>
            <button type="button" x-on:click="remove(toast.id)" class="shrink-0 opacity-60 hover:opacity-100" aria-label="{{ __('Fermer') }}">
                &times;
            </button>
        </div>
    </template>
</div>
