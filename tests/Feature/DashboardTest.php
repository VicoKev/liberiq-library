<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservationAction;
use App\Enums\CopyStatus;
use App\Livewire\Dashboard;
use App\Models\Borrowing;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\KycVerification;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a staff member sees the KPI dashboard', function () {
    $staff = User::factory()->create();
    $staff->assignRole('Bibliothécaire');

    $copy = Copy::factory()->create();
    Borrowing::factory()->for($copy)->create();

    Livewire::actingAs($staff)
        ->test(Dashboard::class)
        ->assertSee(__('Emprunts en cours'))
        ->assertSee('1');
});

test('a member without management permissions sees the personal circulation summary', function () {
    $member = subscribedMember();

    Livewire::actingAs($member)
        ->test(Dashboard::class)
        ->assertDontSee(__('Emprunts en cours'));
});

test('a member can see their own active borrowings on the dashboard', function () {
    $member = subscribedMember();
    $copy = Copy::factory()->create();
    Borrowing::factory()->for($copy)->for($member)->create();

    Livewire::actingAs($member)
        ->test(Dashboard::class)
        ->assertSee($copy->book->title);
});

test('the dashboard renders over HTTP for an active member', function () {
    $member = subscribedMember();

    $this->actingAs($member)->get(route('dashboard'))->assertSuccessful();
});

test('a member sees their queue position for a pending reservation', function () {
    $member = subscribedMember();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create(['status' => CopyStatus::BORROWED]);

    $reservation = app(CreateReservationAction::class)->execute($member, $copy->book, $branch);

    Livewire::actingAs($member)
        ->test(Dashboard::class)
        ->assertSee(__('position :position', ['position' => $reservation->fresh()->queue_position]));
});

test('a staff member sees a today panel with due, overdue and expiring items', function () {
    $staff = User::factory()->create();
    $staff->assignRole('Bibliothécaire');

    $dueTodayCopy = Copy::factory()->create();
    $dueTodayBorrower = User::factory()->create(['first_name' => 'Alice', 'last_name' => 'Martin']);
    Borrowing::factory()->for($dueTodayCopy)->for($dueTodayBorrower)->create(['due_at' => now()]);

    $overdueCopy = Copy::factory()->create();
    $overdueBorrower = User::factory()->create(['first_name' => 'Bob', 'last_name' => 'Dupont']);
    Borrowing::factory()->overdue()->for($overdueCopy)->for($overdueBorrower)->create();

    $reservation = Reservation::factory()->ready()->create(['expires_at' => now()]);

    $kycVerification = KycVerification::factory()->pending()->create();

    Livewire::actingAs($staff)
        ->test(Dashboard::class)
        ->assertSee(__("À faire aujourd'hui"))
        ->assertSee('Alice Martin')
        ->assertSee('Bob Dupont')
        ->assertSee($reservation->book->title)
        ->assertSee($kycVerification->user->first_name);
});

test('the today panel omits the kyc section for staff without kyc.review', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('borrowings.manage');
    KycVerification::factory()->pending()->create();

    Livewire::actingAs($staff)
        ->test(Dashboard::class)
        ->assertDontSee(__("Vérifications d'identité en attente"));
});
