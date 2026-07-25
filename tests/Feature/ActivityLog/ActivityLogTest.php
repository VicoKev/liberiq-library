<?php

declare(strict_types=1);

use App\Livewire\ActivityLog\Index;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without audit.view cannot access the activity log', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('creating a branch records an activity log entry', function () {
    $branch = Branch::factory()->create(['name' => 'Bibliothèque Test']);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Branch::class,
        'subject_id' => $branch->id,
        'event' => 'created',
    ]);
});

test('a user with audit.view can see logged activity in the queue', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('audit.view');

    Branch::factory()->create(['name' => 'Bibliothèque Visible']);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('subjectType', Branch::class)
        ->assertSee('created');
});
