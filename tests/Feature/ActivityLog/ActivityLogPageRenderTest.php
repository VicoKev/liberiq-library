<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a staff member can load the activity log over HTTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('audit.view');

    $this->actingAs($user)->get(route('activity-log.index'))->assertSuccessful();
});

test('a user without audit.view is forbidden from the activity log over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('activity-log.index'))->assertForbidden();
});
