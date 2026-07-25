{{--
    Cascading département > commune > arrondissement > quartier picker, plus an OSM map for
    precise coordinates. Pair with the App\Livewire\Concerns\SelectsLocation trait, which supplies
    every property and computed collection referenced here — drop this into any form that needs
    precise Benin geolocation.
--}}
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.select wire:model.live="departement_id" id="departement_id" :label="__('Département')" required>
            <option value="">{{ __('Sélectionner…') }}</option>
            @foreach ($this->departements as $departement)
                <option value="{{ $departement->id }}">{{ $departement->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select wire:model.live="commune_id" id="commune_id" :label="__('Commune')" :disabled="$this->departement_id === ''" required>
            <option value="">{{ __('Sélectionner…') }}</option>
            @foreach ($this->communes as $commune)
                <option value="{{ $commune->id }}">{{ $commune->name }}</option>
            @endforeach
        </x-ui.select>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.select wire:model.live="arrondissement_id" id="arrondissement_id" :label="__('Arrondissement')" :disabled="$this->commune_id === ''" required>
            <option value="">{{ __('Sélectionner…') }}</option>
            @foreach ($this->arrondissements as $arrondissement)
                <option value="{{ $arrondissement->id }}">{{ $arrondissement->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select wire:model.live="quartier_id" id="quartier_id" :label="__('Quartier')" :disabled="$this->arrondissement_id === ''" required>
            <option value="">{{ __('Sélectionner…') }}</option>
            @foreach ($this->quartiers as $quartier)
                <option value="{{ $quartier->id }}">{{ $quartier->name }}</option>
            @endforeach
        </x-ui.select>
    </div>

    <div>
        <p class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ __('Position sur la carte') }}
            <span class="text-danger" aria-hidden="true">*</span>
        </p>

        {{-- Decorative/supplementary: purely mouse-driven, and the latitude/longitude inputs
        below already provide a fully accessible, keyboard-operable equivalent. --}}
        <div
            wire:ignore
            aria-hidden="true"
            role="presentation"
            x-data="{ map: null }"
            x-init="map = await renderLocationMap($el, {
                latitude: @js($this->latitude),
                longitude: @js($this->longitude),
                onMove: (lat, lng) => { $wire.set('latitude', lat); $wire.set('longitude', lng); },
            })"
            x-on:location-coordinates-changed.window="map?.setPosition($event.detail.lat, $event.detail.lng)"
            class="h-64 w-full overflow-hidden rounded-lg border border-gray-200 dark:border-gray-800"
        ></div>

        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
            {{ __('Cliquez sur la carte (ou déplacez le repère) pour positionner précisément la succursale — ou saisissez les coordonnées directement.') }}
        </p>

        <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.input wire:model.live.debounce.500ms="latitude" id="latitude" type="number" step="0.000001" min="-90" max="90" :label="__('Latitude')" required />
            <x-ui.input wire:model.live.debounce.500ms="longitude" id="longitude" type="number" step="0.000001" min="-180" max="180" :label="__('Longitude')" required />
        </div>
    </div>
</div>
