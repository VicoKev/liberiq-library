<?php

declare(strict_types=1);

use App\Livewire\Calendar\Index;
use App\Models\Borrowing;
use App\Models\Copy;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without borrowings.manage cannot access the calendar', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('a staff member sees due borrowings and expiring reservations for the current month', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('borrowings.manage');

    $copy = Copy::factory()->create();
    Borrowing::factory()->for($copy)->create(['due_at' => now()->addDays(2)]);

    Reservation::factory()->ready()->create(['expires_at' => now()->addDay()]);

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->assertSuccessful()
        ->assertSee(__('retour(s)'))
        ->assertSee(__('réservation(s)'));
});

test('a staff member can navigate to the previous and next month', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('borrowings.manage');

    $currentMonth = now()->month;

    $component = Livewire::actingAs($staff)->test(Index::class);

    $component->call('nextMonth');
    expect($component->get('month'))->toBe(now()->addMonth()->month);

    $component->call('previousMonth');
    $component->call('previousMonth');
    expect($component->get('month'))->toBe(now()->subMonth()->month);

    $component->call('goToToday');
    expect($component->get('month'))->toBe($currentMonth);
});

test('the calendar page renders over HTTP for a user with borrowings.manage', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('borrowings.manage');

    $this->actingAs($staff)->get(route('calendar.index'))->assertSuccessful();
});
