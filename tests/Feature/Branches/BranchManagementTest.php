<?php

declare(strict_types=1);

use App\Livewire\Branches\Index;
use App\Models\Branch;
use App\Models\Departement;
use App\Models\Quartier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without the branches permission cannot view the branches page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('a user with the branches.manage permission can create a branch', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('branches.view', 'branches.manage');
    $quartier = Quartier::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Bibliothèque Centrale')
        ->set('code', 'BR-CENTRAL')
        ->set('departement_id', $quartier->arrondissement->commune->departement_id)
        ->set('commune_id', $quartier->arrondissement->commune_id)
        ->set('arrondissement_id', $quartier->arrondissement_id)
        ->set('quartier_id', $quartier->id)
        ->set('phone', '+229 21 30 00 00')
        ->set('latitude', 6.35)
        ->set('longitude', 2.42)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('branches', [
        'name' => 'Bibliothèque Centrale',
        'code' => 'BR-CENTRAL',
        'quartier_id' => $quartier->id,
    ]);
});

test('creating a branch without a quartier fails validation', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('branches.view', 'branches.manage');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Bibliothèque Centrale')
        ->set('code', 'BR-CENTRAL')
        ->call('save')
        ->assertHasErrors(['departement_id', 'commune_id', 'arrondissement_id', 'quartier_id', 'phone', 'latitude', 'longitude']);
});

test('editing a branch pre-fills the location cascade from its quartier', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('branches.view', 'branches.manage');
    $quartier = Quartier::factory()->create();
    $branch = Branch::factory()->create(['quartier_id' => $quartier->id]);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('edit', $branch->id)
        ->assertSet('departement_id', $quartier->arrondissement->commune->departement_id)
        ->assertSet('commune_id', $quartier->arrondissement->commune_id)
        ->assertSet('arrondissement_id', $quartier->arrondissement_id)
        ->assertSet('quartier_id', $quartier->id);
});

test('typing a latitude and longitude dispatches an event so the map pin can follow', function () {
    // Regression guard: the map container is wire:ignore'd (Livewire never touches it after first
    // render), so typing coordinates by hand only moves the pin if this event actually fires.
    $user = User::factory()->create();
    $user->givePermissionTo('branches.view', 'branches.manage');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->set('latitude', 6.35)
        ->set('longitude', 2.42)
        ->assertDispatched('location-coordinates-changed', lat: 6.35, lng: 2.42);
});

test('changing the département resets the rest of the location cascade', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('branches.view', 'branches.manage');
    $quartier = Quartier::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->set('departement_id', $quartier->arrondissement->commune->departement_id)
        ->set('commune_id', $quartier->arrondissement->commune_id)
        ->set('arrondissement_id', $quartier->arrondissement_id)
        ->set('quartier_id', $quartier->id)
        ->set('departement_id', Departement::factory()->create()->id)
        ->assertSet('commune_id', '')
        ->assertSet('arrondissement_id', '')
        ->assertSet('quartier_id', '');
});

test('the branch form marks required fields with an asterisk and leaves optional ones bare', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('branches.view', 'branches.manage');

    $html = Livewire::actingAs($user)->test(Index::class)->call('create')->html();

    expect($html)->toContain('Nom')
        ->toContain('Adresse')
        ->toContain('text-danger" aria-hidden="true">*');

    // "Adresse" is nullable — its <label> block must not carry an asterisk.
    preg_match('/for="address"[^<]*<\/label>/s', $html, $addressLabel);
    expect($addressLabel[0] ?? '')->not->toContain('*');

    // "Téléphone" is required — its <label> block must carry an asterisk.
    preg_match('/for="phone".*?<\/label>/s', $html, $phoneLabel);
    expect($phoneLabel[0] ?? '')->toContain('*');
});

test('a user with only branches.view cannot create a branch', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('branches.view');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->assertForbidden();
});

test('a super admin can archive a branch', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $branch = Branch::factory()->create();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('delete', $branch->id);

    $this->assertSoftDeleted($branch);
});
