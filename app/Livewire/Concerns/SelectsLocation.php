<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Arrondissement;
use App\Models\Commune;
use App\Models\Departement;
use App\Models\Quartier;
use Illuminate\Database\Eloquent\Collection;

/**
 * Drives the reusable <x-location-picker> component: a cascading département > commune >
 * arrondissement > quartier select, plus a latitude/longitude pair set from the OSM map. Any
 * Livewire component that needs precise Benin geolocation can pull this in rather than
 * re-implementing the cascade.
 */
trait SelectsLocation
{
    public string $departement_id = '';

    public string $commune_id = '';

    public string $arrondissement_id = '';

    public string $quartier_id = '';

    public ?float $latitude = null;

    public ?float $longitude = null;

    public function updatedDepartementId(): void
    {
        $this->reset(['commune_id', 'arrondissement_id', 'quartier_id']);
    }

    public function updatedCommuneId(): void
    {
        $this->reset(['arrondissement_id', 'quartier_id']);
    }

    public function updatedArrondissementId(): void
    {
        $this->reset('quartier_id');
    }

    /**
     * Keeps the map's pin in sync when the latitude/longitude fields are typed by hand instead of
     * clicked on the map — the map container is wire:ignore'd, so it never sees this change on
     * its own and has to be told about it via a browser event.
     */
    public function updatedLatitude(): void
    {
        $this->dispatchLocationCoordinatesChanged();
    }

    public function updatedLongitude(): void
    {
        $this->dispatchLocationCoordinatesChanged();
    }

    /**
     * @return Collection<int, Departement>
     */
    public function getDepartementsProperty(): Collection
    {
        return Departement::query()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Commune>
     */
    public function getCommunesProperty(): Collection
    {
        if ($this->departement_id === '') {
            return new Collection;
        }

        return Commune::query()->where('departement_id', $this->departement_id)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Arrondissement>
     */
    public function getArrondissementsProperty(): Collection
    {
        if ($this->commune_id === '') {
            return new Collection;
        }

        return Arrondissement::query()->where('commune_id', $this->commune_id)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Quartier>
     */
    public function getQuartiersProperty(): Collection
    {
        if ($this->arrondissement_id === '') {
            return new Collection;
        }

        return Quartier::query()->where('arrondissement_id', $this->arrondissement_id)->orderBy('name')->get();
    }

    /**
     * Pre-fills the cascade from an already-selected quartier, so editing a record shows the
     * chain of selects already populated instead of empty.
     */
    protected function fillLocationFrom(Quartier $quartier): void
    {
        $arrondissement = $quartier->arrondissement;
        $commune = $arrondissement->commune;

        $this->departement_id = $commune->departement_id;
        $this->commune_id = $commune->id;
        $this->arrondissement_id = $arrondissement->id;
        $this->quartier_id = $quartier->id;
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function locationValidationRules(): array
    {
        return [
            'departement_id' => ['required', 'uuid', 'exists:departements,id'],
            'commune_id' => ['required', 'uuid', 'exists:communes,id'],
            'arrondissement_id' => ['required', 'uuid', 'exists:arrondissements,id'],
            'quartier_id' => ['required', 'uuid', 'exists:quartiers,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    private function dispatchLocationCoordinatesChanged(): void
    {
        if ($this->latitude !== null && $this->longitude !== null) {
            $this->dispatch('location-coordinates-changed', lat: $this->latitude, lng: $this->longitude);
        }
    }
}
