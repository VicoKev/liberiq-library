<?php

declare(strict_types=1);

use App\Actions\Circulation\CreateBorrowingAction;
use App\Actions\Circulation\ExtendBorrowingAction;
use App\Actions\Circulation\ReturnBorrowingAction;
use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Events\BorrowingCreated;
use App\Events\BorrowingReturned;
use App\Exceptions\Circulation\BorrowingNotAllowedException;
use App\Models\Copy;
use App\Models\KycVerification;
use App\Models\Penalty;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Event;

test('creating a borrowing marks the copy as borrowed and decrements availability', function () {
    Event::fake([BorrowingCreated::class]);

    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    expect($copy->book->fresh()->available_copies)->toBe(1);

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);

    expect($borrowing->status)->toBe(BorrowingStatus::ACTIVE);
    expect($borrowing->issued_by)->toBe($staff->id);
    expect($borrowing->branch_id)->toBe($copy->branch_id);
    expect($copy->fresh()->status)->toBe(CopyStatus::BORROWED);
    expect($copy->book->fresh()->available_copies)->toBe(0);

    Event::assertDispatched(BorrowingCreated::class);
});

test('a copy that is not available cannot be borrowed', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create(['status' => CopyStatus::BORROWED]);

    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
})->throws(BorrowingNotAllowedException::class);

test('a suspended member cannot borrow', function () {
    $member = User::factory()->suspended()->create();
    KycVerification::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
})->throws(BorrowingNotAllowedException::class);

test('a member without approved kyc cannot borrow', function () {
    $member = User::factory()->create();
    KycVerification::factory()->pending()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
})->throws(BorrowingNotAllowedException::class);

test('a member without an active subscription cannot borrow', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
})->throws(BorrowingNotAllowedException::class);

test('a member who reached their subscription quota cannot borrow another copy', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();

    $member->activeSubscription()->membershipPlan->update(['max_simultaneous_borrowings' => 1]);

    $firstCopy = Copy::factory()->create();
    app(CreateBorrowingAction::class)->execute($member, $firstCopy, $staff);

    $secondCopy = Copy::factory()->create();
    app(CreateBorrowingAction::class)->execute($member, $secondCopy, $staff);
})->throws(BorrowingNotAllowedException::class);

test('a member with unpaid penalties over the blocking threshold cannot borrow', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    Penalty::factory()->for($member)->create([
        'amount' => config('circulation.penalty.blocking_threshold'),
    ]);

    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
})->throws(BorrowingNotAllowedException::class);

test('returning a borrowing frees the copy', function () {
    Event::fake([BorrowingReturned::class]);

    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);

    $returned = app(ReturnBorrowingAction::class)->execute($borrowing, $staff);

    expect($returned->status)->toBe(BorrowingStatus::RETURNED);
    expect($returned->returned_by)->toBe($staff->id);
    expect($copy->fresh()->status)->toBe(CopyStatus::AVAILABLE);
    expect($copy->book->fresh()->available_copies)->toBe(1);

    Event::assertDispatched(BorrowingReturned::class);
});

test('returning a borrowing late applies a penalty capped at the configured maximum', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    $borrowing->update(['due_at' => now()->subDays(100)]);

    app(ReturnBorrowingAction::class)->execute($borrowing->fresh(), $staff);

    $this->assertDatabaseHas('penalties', [
        'user_id' => $member->id,
        'borrowing_id' => $borrowing->id,
        'amount' => config('circulation.penalty.cap_per_copy'),
    ]);
});

test('returning a borrowing on time applies no penalty', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    app(ReturnBorrowingAction::class)->execute($borrowing, $staff);

    $this->assertDatabaseCount('penalties', 0);
});

test('a borrowing cannot be returned twice', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    app(ReturnBorrowingAction::class)->execute($borrowing, $staff);

    app(ReturnBorrowingAction::class)->execute($borrowing->fresh(), $staff);
})->throws(BorrowingNotAllowedException::class);

test('extending a borrowing pushes the due date and increments the extension count', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    $originalDueAt = $borrowing->due_at;

    $extended = app(ExtendBorrowingAction::class)->execute($borrowing);

    expect($extended->status)->toBe(BorrowingStatus::EXTENDED);
    expect($extended->extensions_count)->toBe(1);
    expect($extended->due_at->isAfter($originalDueAt))->toBeTrue();
});

test('a borrowing cannot be extended past its maximum extensions', function () {
    $member = User::factory()->create();
    KycVerification::factory()->for($member)->create();
    Subscription::factory()->for($member)->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    $borrowing->update(['extensions_count' => $borrowing->max_extensions]);

    app(ExtendBorrowingAction::class)->execute($borrowing->fresh());
})->throws(BorrowingNotAllowedException::class);
