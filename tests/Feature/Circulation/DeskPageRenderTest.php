<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a staff member can load the circulation desk over HTTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('borrowings.manage');

    $this->actingAs($user)->get(route('circulation.desk'))->assertSuccessful();
});

test('a user without borrowings.manage is forbidden from the circulation desk over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('circulation.desk'))->assertForbidden();
});
