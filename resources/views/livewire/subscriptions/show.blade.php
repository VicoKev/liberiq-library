<div class="mx-auto max-w-3xl">
    @if ($this->activeSubscription)
        <x-ui.card :title="__('Votre abonnement')">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ __('Formule :name, valable jusqu\'au :date (:days jours restants).', [
                    'name' => $this->activeSubscription->membershipPlan->name,
                    'date' => $this->activeSubscription->ends_at->format('d/m/Y'),
                    'days' => max(0, (int) now()->diffInDays($this->activeSubscription->ends_at, false)),
                ]) }}
            </p>

            <dl class="mt-4 grid grid-cols-2 gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2 dark:border-gray-800">
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Emprunts simultanés autorisés') }}</dt>
                    <dd class="text-sm font-medium">{{ $this->activeSubscription->membershipPlan->max_simultaneous_borrowings }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Durée de prêt par emprunt') }}</dt>
                    <dd class="text-sm font-medium">{{ __(':days jours', ['days' => $this->activeSubscription->membershipPlan->loan_duration_days]) }}</dd>
                </div>
            </dl>
        </x-ui.card>
    @else
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">{{ __('Choisissez une formule pour pouvoir emprunter des ouvrages.') }}</p>

        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($this->plans as $plan)
                <x-ui.card :title="$plan->name">
                    @if ($plan->description)
                        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $plan->description }}</p>
                    @endif

                    <dl class="mt-3 space-y-1 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('Prix') }}</dt>
                            <dd class="font-medium">{{ (float) $plan->price === 0.0 ? __('Gratuit') : number_format((float) $plan->price, 0, ',', ' ').' '.config('circulation.penalty.currency') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">{{ __("Durée de l'abonnement") }}</dt>
                            <dd class="font-medium">{{ __(':days jours', ['days' => $plan->duration_days]) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('Emprunts simultanés') }}</dt>
                            <dd class="font-medium">{{ $plan->max_simultaneous_borrowings }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('Durée de prêt par emprunt') }}</dt>
                            <dd class="font-medium">{{ __(':days jours', ['days' => $plan->loan_duration_days]) }}</dd>
                        </div>
                    </dl>

                    <x-ui.button wire:click="subscribe('{{ $plan->id }}')" wire:loading.attr="disabled" variant="primary" class="mt-4 w-full">
                        {{ __('Souscrire') }}
                    </x-ui.button>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
