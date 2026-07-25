<?php

declare(strict_types=1);

use App\Enums\ReservationStatus;
use App\Livewire\Reservations\Index;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without borrowings.manage cannot view the reservations queue', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('the staff can cancel a pending reservation from the queue', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('borrowings.manage');

    $reservation = Reservation::factory()->create(['status' => ReservationStatus::PENDING]);

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->call('cancel', $reservation->id)
        ->assertHasNoErrors();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::CANCELLED);
});
