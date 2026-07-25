<?php

declare(strict_types=1);

use App\Enums\BorrowingStatus;
use App\Livewire\Borrowings\Mine;
use App\Models\Borrowing;
use App\Models\Copy;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a member only sees their own borrowings', function () {
    $member = subscribedMember();
    $otherMember = subscribedMember();

    $ownCopy = Copy::factory()->create();
    $otherCopy = Copy::factory()->create();
    Borrowing::factory()->for($ownCopy)->for($member)->create();
    Borrowing::factory()->for($otherCopy)->for($otherMember)->create();

    Livewire::actingAs($member)
        ->test(Mine::class)
        ->assertSee($ownCopy->book->title)
        ->assertDontSee($otherCopy->book->title);
});

test('the status filter narrows the list to matching borrowings', function () {
    $member = subscribedMember();

    $activeCopy = Copy::factory()->create();
    $returnedCopy = Copy::factory()->create();
    Borrowing::factory()->for($activeCopy)->for($member)->create(['status' => BorrowingStatus::ACTIVE]);
    Borrowing::factory()->returned()->for($returnedCopy)->for($member)->create();

    Livewire::actingAs($member)
        ->test(Mine::class)
        ->set('statusFilter', 'returned')
        ->assertSee($returnedCopy->book->title)
        ->assertDontSee($activeCopy->book->title);
});

test('a member can renew an extendable borrowing', function () {
    $member = subscribedMember();
    $copy = Copy::factory()->create();
    $borrowing = Borrowing::factory()->for($copy)->for($member)->create([
        'status' => BorrowingStatus::ACTIVE,
        'extensions_count' => 0,
        'max_extensions' => 2,
    ]);

    Livewire::actingAs($member)
        ->test(Mine::class)
        ->call('renew', $borrowing->id)
        ->assertDispatched('toast');

    expect($borrowing->refresh())
        ->status->toBe(BorrowingStatus::EXTENDED)
        ->extensions_count->toBe(1);
});

test('a member cannot renew another members borrowing', function () {
    $member = subscribedMember();
    $otherMember = subscribedMember();
    $copy = Copy::factory()->create();
    $borrowing = Borrowing::factory()->for($copy)->for($otherMember)->create([
        'status' => BorrowingStatus::ACTIVE,
    ]);

    Livewire::actingAs($member)
        ->test(Mine::class)
        ->call('renew', $borrowing->id)
        ->assertForbidden();
});

test('a member sees a friendly error when a borrowing can no longer be extended', function () {
    $member = subscribedMember();
    $copy = Copy::factory()->create();
    $borrowing = Borrowing::factory()->for($copy)->for($member)->create([
        'status' => BorrowingStatus::ACTIVE,
        'extensions_count' => 2,
        'max_extensions' => 2,
    ]);

    Livewire::actingAs($member)
        ->test(Mine::class)
        ->call('renew', $borrowing->id)
        ->assertDispatched('toast', type: 'error');

    expect($borrowing->refresh()->extensions_count)->toBe(2);
});

test('the borrowing history page renders over HTTP for an active member', function () {
    $member = subscribedMember();

    $this->actingAs($member)->get(route('borrowings.mine'))->assertSuccessful();
});
