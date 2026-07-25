<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a staff member can load the reservations queue over HTTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('borrowings.manage');

    $this->actingAs($user)->get(route('reservations.index'))->assertSuccessful();
});

test('a user without borrowings.manage is forbidden from the reservations queue over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('reservations.index'))->assertForbidden();
});

test('a staff member can load the membership plans page over HTTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('memberships.manage');

    $this->actingAs($user)->get(route('membership-plans.index'))->assertSuccessful();
});

test('a user without memberships.manage is forbidden from the membership plans page over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('membership-plans.index'))->assertForbidden();
});
