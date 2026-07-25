<?php

declare(strict_types=1);

use App\Livewire\Staff\Index;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without staff.view cannot access the staff page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('a user with staff.manage can assign roles and branches to another user', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('staff.view', 'staff.manage');

    $staffMember = User::factory()->create();
    $branch = Branch::factory()->create();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('edit', $staffMember->id)
        ->set('selectedRoles', ["Agent d'accueil"])
        ->set('selectedBranches', [$branch->id])
        ->call('save')
        ->assertHasNoErrors();

    expect($staffMember->fresh()->hasRole("Agent d'accueil"))->toBeTrue();
    expect($staffMember->fresh()->branches->pluck('id')->all())->toBe([$branch->id]);
});

test('a user with only staff.view cannot manage roles', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('staff.view');

    $staffMember = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('edit', $staffMember->id)
        ->assertForbidden();
});
