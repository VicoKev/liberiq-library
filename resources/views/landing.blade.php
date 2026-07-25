<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }} — {{ __('Gestion de bibliothèque nouvelle génération') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <script>{!! App\Support\ThemeInitScript::JS !!}</script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- This page has no Livewire component on it, so Livewire's assets (which bundle
        Alpine.js) are never auto-injected — without this, the theme toggle's x-data/x-on
        directives below are inert and the button silently does nothing. --}}
        @livewireStyles
    </head>
    <body class="h-full bg-white text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
        <header class="mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold">
                <span class="flex size-8 items-center justify-center rounded-lg bg-brand text-sm font-bold text-white">L</span>
                {{ config('app.name') }}
            </a>

            <div class="flex items-center gap-3">
                <x-theme-toggle />
                <x-ui.button :href="route('login')" variant="ghost">{{ __('Se connecter') }}</x-ui.button>
                <x-ui.button :href="route('register')" variant="primary">{{ __("S'inscrire") }}</x-ui.button>
            </div>
        </header>

        <main>
            <section class="relative overflow-hidden">
                <div class="pointer-events-none absolute inset-x-0 -top-24 -z-10 flex justify-center">
                    <div class="h-72 w-[36rem] rounded-full bg-linear-to-br from-brand/15 via-brand/5 to-transparent blur-3xl dark:from-brand/25 dark:via-brand/10"></div>
                </div>
                <div class="pointer-events-none absolute -top-10 right-1/2 -z-10 -mr-72 size-72 rounded-full bg-brand-glow/10 blur-3xl dark:bg-brand-glow/15"></div>

                <div class="mx-auto max-w-3xl px-6 py-20 text-center sm:py-28">
                    <span class="inline-flex items-center rounded-full border border-gray-200 px-3 py-1 text-xs font-medium text-gray-500 dark:border-gray-800 dark:text-gray-400">
                        {{ __('Catalogue, circulation et réservations en un seul endroit') }}
                    </span>

                    <h1 class="mt-6 text-4xl font-bold tracking-tight text-balance sm:text-5xl">
                        {{ __('La gestion de bibliothèque, enfin simple.') }}
                    </h1>

                    <p class="mt-4 text-lg text-gray-600 text-balance dark:text-gray-400">
                        {{ __("Liberiq Library réunit catalogue, emprunts, réservations, adhésions et statistiques dans une seule application pensée pour votre équipe et vos membres.") }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                        <x-ui.button :href="route('register')" variant="primary" size="lg">{{ __('Créer un compte') }}</x-ui.button>
                        <x-ui.button :href="route('login')" variant="secondary" size="lg">{{ __('Se connecter') }}</x-ui.button>
                    </div>
                </div>
            </section>

            <section class="mx-auto max-w-6xl px-6 pb-24">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <x-ui.card>
                        <span class="flex size-10 items-center justify-center rounded-lg bg-brand-light text-brand dark:bg-indigo-950 dark:text-indigo-300">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                        </span>
                        <h2 class="mt-4 text-sm font-semibold">{{ __('Catalogue') }}</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('Auteurs, collections, couvertures et disponibilité des exemplaires, à jour en temps réel.') }}</p>
                    </x-ui.card>

                    <x-ui.card>
                        <span class="flex size-10 items-center justify-center rounded-lg bg-info-light text-info dark:bg-sky-950 dark:text-sky-300">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.75V16.5L12 14.25 7.5 16.5V3.75m9 0H18A2.25 2.25 0 0 1 20.25 6v12A2.25 2.25 0 0 1 18 20.25H6A2.25 2.25 0 0 1 3.75 18V6A2.25 2.25 0 0 1 6 3.75h1.5m9 0h-9" />
                            </svg>
                        </span>
                        <h2 class="mt-4 text-sm font-semibold">{{ __('Circulation') }}</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('Emprunts, retours et prolongations au poste de circulation, en quelques secondes.') }}</p>
                    </x-ui.card>

                    <x-ui.card>
                        <span class="flex size-10 items-center justify-center rounded-lg bg-success-light text-success dark:bg-emerald-950 dark:text-emerald-300">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                        </span>
                        <h2 class="mt-4 text-sm font-semibold">{{ __('Réservations & calendrier') }}</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __("File d'attente automatique et vue calendrier des échéances à venir.") }}</p>
                    </x-ui.card>

                    <x-ui.card>
                        <span class="flex size-10 items-center justify-center rounded-lg bg-warning-light text-warning dark:bg-amber-950 dark:text-amber-300">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                            </svg>
                        </span>
                        <h2 class="mt-4 text-sm font-semibold">{{ __('Statistiques') }}</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('Tendances, occupation par succursale et rapports exportables en PDF.') }}</p>
                    </x-ui.card>
                </div>
            </section>
        </main>

        <footer class="border-t border-gray-100 py-8 dark:border-gray-900">
            <p class="text-center text-sm text-gray-400">
                &copy; {{ now()->year }} {{ config('app.name') }}. {{ __('Tous droits réservés.') }}
            </p>
        </footer>

        @livewireScripts
    </body>
</html>
