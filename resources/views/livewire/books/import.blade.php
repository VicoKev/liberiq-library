<div>
    <div class="max-w-lg rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Importez un lot d’ouvrages depuis un fichier CSV. Les auteurs, catégories et éditeurs mentionnés sont créés automatiquement s’ils n’existent pas encore.') }}
        </p>

        <button type="button" wire:click="downloadTemplate" class="mb-4 text-sm text-gray-500 underline hover:text-gray-900 dark:hover:text-white">
            {{ __('Télécharger le modèle CSV') }}
        </button>

        <form wire:submit="import" class="space-y-4">
            <div>
                <label class="block text-sm font-medium">
                    {{ __('Fichier CSV') }}
                    <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input wire:model="csvFile" type="file" accept=".csv,text/csv" class="mt-1 block w-full text-sm" />
                @error('csvFile') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled"
                class="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-50 dark:bg-white dark:text-gray-900">
                <span wire:loading.remove>{{ __('Lancer l’import') }}</span>
                <span wire:loading>{{ __('Import en cours…') }}</span>
            </button>
        </form>

        <a href="{{ route('books.index') }}" class="mt-4 block text-center text-sm text-gray-500 hover:text-gray-900 dark:hover:text-white">
            {{ __('Retour au catalogue') }}
        </a>
    </div>
</div>
