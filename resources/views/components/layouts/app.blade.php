<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? config('app.name') }} — {{ config('app.name') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <script>{!! App\Support\ThemeInitScript::JS !!}</script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full bg-gray-50 text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-gray-900 focus:shadow-lg dark:focus:bg-gray-900 dark:focus:text-white">
            {{ __('Aller au contenu principal') }}
        </a>

        <div x-data="{ sidebarOpen: false }" class="flex h-full">
            <div
                x-show="sidebarOpen"
                x-on:click="sidebarOpen = false"
                x-transition.opacity
                class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"
                style="display: none;"
                x-cloak
            ></div>

            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 -translate-x-full flex-col border-r border-gray-200 bg-linear-to-b from-white via-white to-gray-50 transition-transform duration-200 ease-in-out lg:static lg:z-auto lg:flex lg:translate-x-0 dark:border-gray-800 dark:from-gray-900 dark:via-gray-900 dark:to-gray-950"
            >
                <div class="flex h-16 shrink-0 items-center justify-between bg-linear-to-r from-brand/5 to-transparent px-6 dark:from-brand/10">
                    <span class="text-lg font-semibold">{{ config('app.name') }}</span>

                    <button type="button" x-on:click="sidebarOpen = false" class="text-gray-400 hover:text-gray-600 lg:hidden dark:hover:text-gray-200" aria-label="{{ __('Fermer le menu') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav aria-label="{{ __('Navigation principale') }}" class="flex-1 space-y-1 overflow-y-auto px-3">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Tableau de bord') }}
                    </x-nav-link>

                    @unless (auth()->user()->hasRole('Super Admin'))
                        <x-nav-link :href="route('kyc.submit')" :active="request()->routeIs('kyc.submit')">
                            {{ __("Vérification d'identité") }}
                        </x-nav-link>
                        <x-nav-link :href="route('subscription.index')" :active="request()->routeIs('subscription.index')">
                            {{ __('Mon abonnement') }}
                        </x-nav-link>
                        <x-nav-link :href="route('borrowings.mine')" :active="request()->routeIs('borrowings.mine')">
                            {{ __('Mes emprunts') }}
                        </x-nav-link>
                        <x-nav-link :href="route('wishlist.index')" :active="request()->routeIs('wishlist.index')">
                            {{ __('Ma liste de souhaits') }}
                        </x-nav-link>
                    @endunless

                    @can('borrowings.manage')
                        <x-ui.nav-group-label color="orange">{{ __('Circulation') }}</x-ui.nav-group-label>

                        @can('create', App\Models\Borrowing::class)
                            <x-nav-link :href="route('circulation.desk')" :active="request()->routeIs('circulation.*')">
                                {{ __('Poste de circulation') }}
                            </x-nav-link>
                        @endcan

                        @can('borrowings.manage')
                            <x-nav-link :href="route('calendar.index')" :active="request()->routeIs('calendar.*')" :count="App\Support\StaffAlertCounts::overdueBorrowings()">
                                {{ __('Calendrier') }}
                            </x-nav-link>
                        @endcan

                        @can('viewAny', App\Models\Reservation::class)
                            <x-nav-link :href="route('reservations.index')" :active="request()->routeIs('reservations.*')" :count="App\Support\StaffAlertCounts::readyReservations()">
                                {{ __('Réservations') }}
                            </x-nav-link>
                        @endcan
                    @endcan

                    @canany(['memberships.manage', 'kyc.review'])
                        <x-ui.nav-group-label color="teal">{{ __('Membres') }}</x-ui.nav-group-label>

                        @can('memberships.manage')
                            <x-nav-link :href="route('membership-plans.index')" :active="request()->routeIs('membership-plans.*')">
                                {{ __("Formules d'abonnement") }}
                            </x-nav-link>
                        @endcan

                        @can('kyc.review')
                            <x-nav-link :href="route('kyc.index')" :active="request()->routeIs('kyc.*')" :count="App\Support\StaffAlertCounts::pendingKyc()">
                                {{ __('Vérifications KYC') }}
                            </x-nav-link>
                        @endcan
                    @endcanany

                    @can('books.view')
                        <x-ui.nav-group-label color="violet">{{ __('Catalogue') }}</x-ui.nav-group-label>

                        <x-nav-link :href="route('books.index')" :active="request()->routeIs('books.*')">
                            {{ __('Ouvrages') }}
                        </x-nav-link>
                        <x-nav-link :href="route('authors.index')" :active="request()->routeIs('authors.*')">
                            {{ __('Auteurs') }}
                        </x-nav-link>
                        <x-nav-link :href="route('categories.index')" :active="request()->routeIs('categories.*')">
                            {{ __('Catégories') }}
                        </x-nav-link>
                        <x-nav-link :href="route('publishers.index')" :active="request()->routeIs('publishers.*')">
                            {{ __('Éditeurs') }}
                        </x-nav-link>
                        <x-nav-link :href="route('collections.index')" :active="request()->routeIs('collections.*')">
                            {{ __('Collections') }}
                        </x-nav-link>
                    @endcan

                    @php
                        $canSeeAdministration = auth()->user()->can('viewAny', App\Models\Branch::class)
                            || auth()->user()->can('viewAny', App\Models\User::class)
                            || auth()->user()->can('roles.manage')
                            || auth()->user()->can('audit.view')
                            || auth()->user()->can('reports.view');
                    @endphp

                    @if ($canSeeAdministration)
                        <x-ui.nav-group-label color="fuchsia">{{ __('Administration') }}</x-ui.nav-group-label>

                        @can('viewAny', App\Models\Branch::class)
                            <x-nav-link :href="route('branches.index')" :active="request()->routeIs('branches.*')">
                                {{ __('Succursales') }}
                            </x-nav-link>
                        @endcan

                        @can('viewAny', App\Models\User::class)
                            <x-nav-link :href="route('staff.index')" :active="request()->routeIs('staff.*')">
                                {{ __('Personnel') }}
                            </x-nav-link>
                        @endcan

                        @can('roles.manage')
                            <x-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
                                {{ __('Rôles et permissions') }}
                            </x-nav-link>
                        @endcan

                        @can('audit.view')
                            <x-nav-link :href="route('activity-log.index')" :active="request()->routeIs('activity-log.*')">
                                {{ __("Journal d'activité") }}
                            </x-nav-link>
                        @endcan

                        @can('reports.view')
                            <x-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
                                {{ __('Statistiques') }}
                            </x-nav-link>
                        @endcan
                    @endif
                </nav>

                <div class="shrink-0 border-t border-gray-200 p-3 dark:border-gray-800">
                    <div class="flex items-center gap-3 rounded-md p-2">
                        <x-ui.avatar :name="auth()->user()->full_name" :src="auth()->user()->getFirstMediaUrl('avatar') ?: null" size="sm" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ auth()->user()->full_name }}</p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</p>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="relative flex min-w-0 flex-1 flex-col">
                <div class="pointer-events-none fixed top-0 right-0 -z-10 h-96 w-96 rounded-full bg-brand/[0.07] blur-3xl dark:bg-brand/10"></div>

                <header class="flex h-16 shrink-0 items-center gap-3 border-b border-gray-200 bg-white/70 px-4 backdrop-blur-sm sm:px-6 dark:border-gray-800 dark:bg-gray-950/50">
                    <button type="button" x-on:click="sidebarOpen = true" class="text-gray-500 hover:text-gray-900 lg:hidden dark:text-gray-400 dark:hover:text-white" aria-label="{{ __('Ouvrir le menu') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    <h1 class="min-w-0 flex-1 truncate text-lg font-semibold">{{ $header ?? '' }}</h1>

                    @can('books.view')
                        <div class="hidden md:block">
                            @livewire('search.global-search')
                        </div>
                    @endcan

                    <div class="flex items-center gap-2">
                        @livewire('notifications.bell')

                        <x-theme-toggle />

                        <x-ui.dropdown align="right" width="48">
                            <x-slot:trigger>
                                <button type="button" class="flex items-center gap-2 rounded-md p-1 hover:bg-gray-100 dark:hover:bg-gray-800" aria-label="{{ __('Menu utilisateur') }}" aria-haspopup="true" x-bind:aria-expanded="open">
                                    <x-ui.avatar :name="auth()->user()->full_name" :src="auth()->user()->getFirstMediaUrl('avatar') ?: null" size="sm" />
                                </button>
                            </x-slot:trigger>

                            <x-slot:content>
                                <a href="{{ route('profile.edit') }}" role="menuitem" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700">
                                    {{ __('Mon profil') }}
                                </a>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" role="menuitem" class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700">
                                        {{ __('Déconnexion') }}
                                    </button>
                                </form>
                            </x-slot:content>
                        </x-ui.dropdown>
                    </div>
                </header>

                <main id="main-content" class="flex-1 overflow-y-auto p-4 sm:p-6">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <x-ui.toast-container />
    </body>
</html>
