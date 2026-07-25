<?php

declare(strict_types=1);

use App\Models\Arrondissement;
use App\Models\Commune;
use App\Models\Departement;
use App\Models\Quartier;
use Database\Seeders\DecoupageTerritorialBeninSeeder;

test('the benin territorial subdivision dump imports with the expected counts', function () {
    $this->seed(DecoupageTerritorialBeninSeeder::class);

    expect(Departement::count())->toBe(12)
        ->and(Commune::count())->toBe(77)
        ->and(Arrondissement::count())->toBe(546)
        ->and(Quartier::count())->toBe(5304);
});

test('the hierarchy resolves correctly from quartier up to département', function () {
    $this->seed(DecoupageTerritorialBeninSeeder::class);

    $cotonou = Commune::query()->where('name', 'COTONOU')->sole();

    expect($cotonou->departement->name)->toBe('LITTORAL');
    expect($cotonou->arrondissements()->count())->toBeGreaterThan(0);
});

test('a quartier name containing parentheses is imported intact', function () {
    // Regression guard: the dump's tuple parser originally split on every "(...)" pair, which
    // silently dropped this row because its name itself contains parentheses.
    $this->seed(DecoupageTerritorialBeninSeeder::class);

    expect(Quartier::query()->where('name', 'KATAKENON (KAKA TEHOU)')->exists())->toBeTrue();
});

test('a name with an escaped apostrophe in the dump is unescaped correctly', function () {
    // The dump encodes N'DALI as N''DALI (standard SQL single-quote escaping).
    $this->seed(DecoupageTerritorialBeninSeeder::class);

    expect(Commune::query()->where('name', "N'DALI")->exists())->toBeTrue();
});
