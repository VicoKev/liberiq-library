<?php

declare(strict_types=1);

use App\Livewire\Roles\Index;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without roles.manage cannot access the roles page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('a super admin can access the roles page via the gate bypass', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->assertSuccessful()
        ->assertSee('Bibliothécaire')
        ->assertSee('borrowings.manage');
});

test('a user with roles.manage can grant a permission to a role', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('roles.manage');

    $role = Role::query()->where('name', "Agent d'accueil")->sole();

    expect($role->hasPermissionTo('reports.view'))->toBeFalse();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('togglePermission', $role->uuid, 'reports.view');

    expect($role->fresh()->hasPermissionTo('reports.view'))->toBeTrue();
});

test('a user with roles.manage can revoke a permission from a role', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('roles.manage');

    $role = Role::query()->where('name', "Agent d'accueil")->sole();

    expect($role->hasPermissionTo('borrowings.manage'))->toBeTrue();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('togglePermission', $role->uuid, 'borrowings.manage');

    expect($role->fresh()->hasPermissionTo('borrowings.manage'))->toBeFalse();
});

test('the Super Admin role permissions cannot be toggled', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('roles.manage');

    $superAdminRole = Role::query()->where('name', 'Super Admin')->sole();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('togglePermission', $superAdminRole->uuid, 'books.view');

    expect($superAdminRole->fresh()->hasPermissionTo('books.view'))->toBeFalse();
});

test('the roles page renders over HTTP for a user with roles.manage', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('roles.manage');

    $this->actingAs($admin)->get(route('roles.index'))->assertSuccessful();
});
