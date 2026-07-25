<?php

declare(strict_types=1);

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Livewire\Reports\Index;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the statistics survive a real cache round-trip through the database store', function () {
    // Regression guard: config('cache.serializable_classes') is false by default, so the database
    // cache store refuses to unserialize PHP objects (Collection, stdClass) back into real
    // instances — it silently returns __PHP_Incomplete_Class instead, which crashed this page the
    // moment the view called a method on one. The test suite otherwise runs on the array cache
    // store, which never serializes at all and would never have caught this.
    config(['cache.default' => 'database']);
    Artisan::call('cache:clear');

    $staff = User::factory()->create();
    $staff->givePermissionTo('reports.view');

    $book = Book::factory()->create(['title' => 'Notre-Dame de Paris']);
    $copy = Copy::factory()->for($book)->create();
    Borrowing::factory()->for($copy)->create();

    // First render populates the cache; the second reads back the serialized value.
    Livewire::actingAs($staff)->test(Index::class)->assertSuccessful();

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->assertSuccessful()
        ->assertSee('Notre-Dame de Paris');
});

test('a user without reports.view cannot access the statistics page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('a user with reports.view sees the aggregated statistics', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('reports.view');

    $book = Book::factory()->create(['title' => 'Notre-Dame de Paris']);
    $copy = Copy::factory()->for($book)->create();
    Borrowing::factory()->for($copy)->create();

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->assertSuccessful()
        ->assertSee(__('Ouvrages les plus empruntés'))
        ->assertSee('Notre-Dame de Paris');
});

test('the statistics page renders over HTTP for a user with reports.view', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('reports.view');

    $this->actingAs($staff)->get(route('reports.index'))->assertSuccessful();
});

test('a user without reports.view is forbidden from the statistics page over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
});

test('the per-branch statistics count copies, overdue borrowings and pending reservations', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('reports.view');

    $branch = Branch::factory()->create(['name' => 'Succursale Cotonou']);
    Copy::factory()->for($branch)->create();
    $overdueCopy = Copy::factory()->for($branch)->create();
    Borrowing::factory()->for($overdueCopy)->for($branch)->create(['status' => BorrowingStatus::OVERDUE]);
    Reservation::factory()->for($branch)->create(['status' => ReservationStatus::PENDING]);

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->assertSuccessful()
        ->assertSee(__('Statistiques par succursale'))
        ->assertSee('Succursale Cotonou');

    $stats = app(Index::class)->getOverviewProperty()['branch_stats']
        ->firstWhere('name', 'Succursale Cotonou');

    expect($stats['total_copies'])->toBe(2)
        ->and($stats['overdue_borrowings'])->toBe(1)
        ->and($stats['pending_reservations'])->toBe(1);
});
