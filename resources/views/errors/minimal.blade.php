<!DOCTYPE html>
<html lang="fr" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $code }} — {{ config('app.name') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <script>{!! App\Support\ThemeInitScript::JS !!}</script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex h-full flex-col items-center justify-center gap-6 bg-gray-50 px-4 text-center text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
        <p class="text-6xl font-bold text-brand">{{ $code }}</p>

        <div>
            <p class="text-lg font-semibold">{{ $title }}</p>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
        </div>

        <x-ui.button :href="url('/')" variant="primary">{{ __("Retour à l'accueil") }}</x-ui.button>
    </body>
</html>
