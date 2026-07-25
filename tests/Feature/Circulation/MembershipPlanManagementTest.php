<?php

declare(strict_types=1);

use App\Livewire\MembershipPlans\Index;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without memberships.manage cannot access membership plans', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('a user with memberships.manage can create a membership plan', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('memberships.manage');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Premium')
        ->set('max_simultaneous_borrowings', 10)
        ->set('loan_duration_days', 30)
        ->set('price', '5000')
        ->set('duration_days', 365)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('membership_plans', ['name' => 'Premium']);
});
