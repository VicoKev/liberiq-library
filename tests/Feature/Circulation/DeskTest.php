<?php

declare(strict_types=1);

use App\Enums\CopyStatus;
use App\Enums\PenaltyStatus;
use App\Enums\ReservationStatus;
use App\Livewire\Circulation\Desk;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\KycVerification;
use App\Models\Penalty;
use App\Models\Reservation;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->staff = User::factory()->create();
    $this->staff->givePermissionTo('borrowings.manage', 'penalties.manage');
});

test('a user without borrowings.manage cannot access the circulation desk', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Desk::class)
        ->assertForbidden();
});

test('the staff can find a member by email', function () {
    $member = User::factory()->create();

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->set('memberEmail', $member->email)
        ->call('findMember')
        ->assertSet('memberId', $member->id);
});

test('the staff can add an available copy to the cart and confirm the loan', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $copy = Copy::factory()->create();

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->set('memberEmail', $member->email)
        ->call('findMember')
        ->set('copyBarcode', $copy->barcode)
        ->call('addToCart')
        ->assertHasNoErrors()
        ->call('confirmBorrowings')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('borrowings', [
        'user_id' => $member->id,
        'copy_id' => $copy->id,
    ]);
    expect($copy->fresh()->status)->toBe(CopyStatus::BORROWED);
});

test('an unavailable copy cannot be added to the cart', function () {
    $member = User::factory()->create();
    $copy = Copy::factory()->create(['status' => CopyStatus::BORROWED]);

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->set('memberEmail', $member->email)
        ->call('findMember')
        ->set('copyBarcode', $copy->barcode)
        ->call('addToCart')
        ->assertHasErrors(['copyBarcode']);
});

test('the staff can process a return by barcode', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $copy = Copy::factory()->create();

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->set('memberEmail', $member->email)
        ->call('findMember')
        ->set('copyBarcode', $copy->barcode)
        ->call('addToCart')
        ->call('confirmBorrowings');

    expect($copy->fresh()->status)->toBe(CopyStatus::BORROWED);

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->call('switchMode', 'return')
        ->set('returnBarcode', $copy->barcode)
        ->call('processReturn')
        ->assertHasNoErrors();

    expect($copy->fresh()->status)->toBe(CopyStatus::AVAILABLE);
});

test('the staff can pay a member penalty', function () {
    $member = User::factory()->create();
    $penalty = Penalty::factory()->for($member)->create();

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->set('memberEmail', $member->email)
        ->call('findMember')
        ->call('payPenalty', $penalty->id)
        ->assertHasNoErrors();

    expect($penalty->fresh()->status)->toBe(PenaltyStatus::PAID);
});

test('the staff can waive a member penalty with a reason', function () {
    $member = User::factory()->create();
    $penalty = Penalty::factory()->for($member)->create();

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->set('memberEmail', $member->email)
        ->call('findMember')
        ->call('startWaivingPenalty', $penalty->id)
        ->set('waiveReason', 'Geste commercial')
        ->call('confirmWaivePenalty')
        ->assertHasNoErrors();

    expect($penalty->fresh()->status)->toBe(PenaltyStatus::WAIVED);
    expect($penalty->fresh()->waived_reason)->toBe('Geste commercial');
});

test('the staff can reserve a book for a member', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create(['status' => CopyStatus::BORROWED]);

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->set('memberEmail', $member->email)
        ->call('findMember')
        ->set('reserveBranchId', $branch->id)
        ->call('reserveBook', $copy->book_id)
        ->assertHasNoErrors();

    $this->assertDatabaseHas('reservations', [
        'user_id' => $member->id,
        'book_id' => $copy->book_id,
        'status' => ReservationStatus::PENDING->value,
    ]);
});

test('the staff can scan a copy held by a ready reservation to complete the pickup', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create();

    $reservation = Reservation::query()->create([
        'user_id' => $member->id,
        'book_id' => $copy->book_id,
        'branch_id' => $branch->id,
        'copy_id' => $copy->id,
        'status' => ReservationStatus::READY,
        'requested_at' => now(),
        'ready_at' => now(),
        'expires_at' => now()->addDays(3),
    ]);
    $copy->update(['status' => CopyStatus::RESERVED]);

    Livewire::actingAs($this->staff)
        ->test(Desk::class)
        ->set('memberEmail', $member->email)
        ->call('findMember')
        ->set('copyBarcode', $copy->barcode)
        ->call('addToCart')
        ->assertHasNoErrors()
        ->call('confirmBorrowings')
        ->assertHasNoErrors();

    expect($copy->fresh()->status)->toBe(CopyStatus::BORROWED);
    expect($reservation->fresh()->status)->toBe(ReservationStatus::FULFILLED);
    $this->assertDatabaseHas('borrowings', [
        'user_id' => $member->id,
        'copy_id' => $copy->id,
    ]);
});
