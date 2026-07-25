<?php

declare(strict_types=1);

use App\Enums\ReservationStatus;
use App\Livewire\Books\Show;
use App\Models\Book;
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

test('a member can reserve a book that has no available copy', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    KycVerification::factory()->for($user)->create();

    $branch = Branch::factory()->create();
    $book = Book::factory()->create();
    Copy::factory()->for($book)->for($branch)->create(['status' => App\Enums\CopyStatus::BORROWED]);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->set('reserveBranchId', $branch->id)
        ->call('reserve')
        ->assertHasNoErrors();

    expect(Reservation::query()->where('user_id', $user->id)->where('book_id', $book->id)->exists())->toBeTrue();
});

test('the reservation panel is not shown once a copy is available', function () {
    $book = Book::factory()->create();
    Copy::factory()->for($book)->create();

    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $this->actingAs($user)->get(route('books.show', $book))
        ->assertDontSee('Aucun exemplaire disponible');
});

test('the reservation panel is shown once no copy is available', function () {
    $book = Book::factory()->create();
    Copy::factory()->for($book)->create(['status' => App\Enums\CopyStatus::BORROWED]);

    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $this->actingAs($user)->get(route('books.show', $book))
        ->assertSee('Aucun exemplaire disponible');
});

test('a member without an approved kyc cannot reserve a book', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $branch = Branch::factory()->create();
    $book = Book::factory()->create();
    Copy::factory()->for($book)->for($branch)->create(['status' => App\Enums\CopyStatus::BORROWED]);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->set('reserveBranchId', $branch->id)
        ->call('reserve')
        ->assertDispatched('toast', type: 'error');
});

test('a member cannot reserve the same book twice', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    KycVerification::factory()->for($user)->create();

    $branch = Branch::factory()->create();
    $book = Book::factory()->create();
    Copy::factory()->for($book)->for($branch)->create(['status' => App\Enums\CopyStatus::BORROWED]);

    Reservation::factory()->create([
        'user_id' => $user->id,
        'book_id' => $book->id,
        'branch_id' => $branch->id,
        'status' => ReservationStatus::PENDING,
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->set('reserveBranchId', $branch->id)
        ->call('reserve')
        ->assertDispatched('toast', type: 'error');
});
