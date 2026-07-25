<?php

declare(strict_types=1);

use App\Enums\CopyStatus;
use App\Livewire\Books\Show;
use App\Models\Book;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without copies.manage cannot add a copy', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $book = Book::factory()->create();

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('addCopy')
        ->assertForbidden();
});

test('a user with copies.manage can add a copy and the book counters update', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $branch = Branch::factory()->create();

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('addCopy')
        ->set('branch_id', $branch->id)
        ->set('barcode', 'CP-00000001')
        ->call('saveCopy')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('copies', ['barcode' => 'CP-00000001', 'book_id' => $book->id]);

    expect($book->fresh()->total_copies)->toBe(1);
    expect($book->fresh()->available_copies)->toBe(1);
});

test('changing a copy status to in_repair reduces available copies but not total copies', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($book)->for($branch)->create();

    expect($book->fresh()->available_copies)->toBe(1);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('editCopy', $copy->id)
        ->set('status', CopyStatus::IN_REPAIR->value)
        ->call('saveCopy')
        ->assertHasNoErrors();

    expect($copy->fresh()->status)->toBe(CopyStatus::IN_REPAIR);
    expect($book->fresh()->total_copies)->toBe(1);
    expect($book->fresh()->available_copies)->toBe(0);
});

test('removing a copy updates the book counters', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($book)->for($branch)->create();

    expect($book->fresh()->total_copies)->toBe(1);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('deleteCopy', $copy->id);

    $this->assertSoftDeleted($copy);
    expect($book->fresh()->total_copies)->toBe(0);
    expect($book->fresh()->available_copies)->toBe(0);
});

test('a copy barcode must be unique', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $branch = Branch::factory()->create();
    Copy::factory()->for($book)->for($branch)->create(['barcode' => 'CP-DUPLICATE']);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('addCopy')
        ->set('branch_id', $branch->id)
        ->set('barcode', 'CP-DUPLICATE')
        ->call('saveCopy')
        ->assertHasErrors(['barcode']);
});
