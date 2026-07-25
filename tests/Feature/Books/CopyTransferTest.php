<?php

declare(strict_types=1);

use App\Enums\CopyStatus;
use App\Livewire\Books\Show;
use App\Models\Book;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\Shelf;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user with copies.manage can transfer an available copy to another branch', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $originBranch = Branch::factory()->create();
    $destinationBranch = Branch::factory()->create();
    $copy = Copy::factory()->for($book)->for($originBranch)->create(['status' => CopyStatus::AVAILABLE]);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('transferCopy', $copy->id)
        ->set('transferBranchId', $destinationBranch->id)
        ->call('saveTransfer')
        ->assertHasNoErrors()
        ->assertDispatched('toast', type: 'success');

    expect($copy->fresh()->branch_id)->toBe($destinationBranch->id);
});

test('transferring a copy assigns the chosen shelf at the destination branch', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $originBranch = Branch::factory()->create();
    $destinationBranch = Branch::factory()->create();
    $shelf = Shelf::factory()->for($destinationBranch)->create();
    $copy = Copy::factory()->for($book)->for($originBranch)->create(['status' => CopyStatus::AVAILABLE]);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('transferCopy', $copy->id)
        ->set('transferBranchId', $destinationBranch->id)
        ->set('transferShelfId', $shelf->id)
        ->call('saveTransfer')
        ->assertHasNoErrors();

    expect($copy->fresh())
        ->branch_id->toBe($destinationBranch->id)
        ->shelf_id->toBe($shelf->id);
});

test('a borrowed copy cannot be transferred', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $originBranch = Branch::factory()->create();
    $destinationBranch = Branch::factory()->create();
    $copy = Copy::factory()->for($book)->for($originBranch)->create(['status' => CopyStatus::BORROWED]);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('transferCopy', $copy->id)
        ->set('transferBranchId', $destinationBranch->id)
        ->call('saveTransfer')
        ->assertDispatched('toast', type: 'error');

    expect($copy->fresh()->branch_id)->toBe($originBranch->id);
});

test('transferring to the same branch is rejected', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($book)->for($branch)->create(['status' => CopyStatus::AVAILABLE]);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('transferCopy', $copy->id)
        ->set('transferBranchId', $branch->id)
        ->call('saveTransfer')
        ->assertDispatched('toast', type: 'error');
});

test('a user without copies.manage cannot transfer a copy', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $book = Book::factory()->create();
    $copy = Copy::factory()->for($book)->create(['status' => CopyStatus::AVAILABLE]);

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->call('transferCopy', $copy->id)
        ->assertForbidden();
});

test('the transfer button is hidden for unavailable copies', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'copies.manage');

    $book = Book::factory()->create();
    $copy = Copy::factory()->for($book)->create(['status' => CopyStatus::BORROWED]);

    $html = Livewire::actingAs($user)->test(Show::class, ['book' => $book])->html();

    expect($html)->not->toContain("wire:click=\"transferCopy('{$copy->id}')\"");
});
