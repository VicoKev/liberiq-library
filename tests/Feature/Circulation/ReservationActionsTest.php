<?php

declare(strict_types=1);

use App\Actions\Circulation\CreateBorrowingAction;
use App\Actions\Circulation\ReturnBorrowingAction;
use App\Actions\Reservations\CancelReservationAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\Reservations\ReservationNotAllowedException;
use App\Jobs\ExpireReservationsJob;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\Reservation;
use App\Models\User;

test('reserving a book with no available copy creates a pending reservation', function () {
    $member = subscribedMember();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create(['status' => CopyStatus::BORROWED]);

    $reservation = app(CreateReservationAction::class)->execute($member, $copy->book, $branch);

    expect($reservation->status)->toBe(ReservationStatus::PENDING);
});

test('reserving a book with an available copy immediately promotes the reservation to ready', function () {
    $member = subscribedMember();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create();

    $reservation = app(CreateReservationAction::class)->execute($member, $copy->book, $branch);

    expect($reservation->status)->toBe(ReservationStatus::READY);
    expect($reservation->copy_id)->toBe($copy->id);
    expect($copy->fresh()->status)->toBe(CopyStatus::RESERVED);
});

test('a member cannot reserve the same book twice', function () {
    $member = subscribedMember();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create(['status' => CopyStatus::BORROWED]);

    app(CreateReservationAction::class)->execute($member, $copy->book, $branch);
    app(CreateReservationAction::class)->execute($member, $copy->book, $branch);
})->throws(ReservationNotAllowedException::class);

test('returning a copy promotes the oldest pending reservation in FIFO order', function () {
    $branch = Branch::factory()->create();
    $borrower = subscribedMember();
    $staff = User::factory()->create();
    $copy = Copy::factory()->for($branch)->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($borrower, $copy, $staff);

    $firstInLine = subscribedMember();
    $secondInLine = subscribedMember();

    $firstReservation = app(CreateReservationAction::class)->execute($firstInLine, $copy->book, $branch);
    $secondReservation = app(CreateReservationAction::class)->execute($secondInLine, $copy->book, $branch);

    expect($firstReservation->status)->toBe(ReservationStatus::PENDING);
    expect($secondReservation->status)->toBe(ReservationStatus::PENDING);

    app(ReturnBorrowingAction::class)->execute($borrowing, $staff);

    expect($firstReservation->fresh()->status)->toBe(ReservationStatus::READY);
    expect($firstReservation->fresh()->copy_id)->toBe($copy->id);
    expect($secondReservation->fresh()->status)->toBe(ReservationStatus::PENDING);
    expect($copy->fresh()->status)->toBe(CopyStatus::RESERVED);
});

test('a ready reservation can be fulfilled into a borrowing', function () {
    $member = subscribedMember();
    $branch = Branch::factory()->create();
    $staff = User::factory()->create();
    $copy = Copy::factory()->for($branch)->create();

    $reservation = app(CreateReservationAction::class)->execute($member, $copy->book, $branch);
    expect($reservation->status)->toBe(ReservationStatus::READY);

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy->fresh(), $staff, $reservation);

    expect($borrowing->user_id)->toBe($member->id);
    expect($reservation->fresh()->status)->toBe(ReservationStatus::FULFILLED);
    expect($copy->fresh()->status)->toBe(CopyStatus::BORROWED);
});

test('cancelling a ready reservation releases the copy and promotes the next reservation', function () {
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create();

    $firstInLine = subscribedMember();
    $secondInLine = subscribedMember();

    $firstReservation = app(CreateReservationAction::class)->execute($firstInLine, $copy->book, $branch);
    $secondReservation = app(CreateReservationAction::class)->execute($secondInLine, $copy->book, $branch);

    expect($firstReservation->status)->toBe(ReservationStatus::READY);

    app(CancelReservationAction::class)->execute($firstReservation);

    expect($firstReservation->fresh()->status)->toBe(ReservationStatus::CANCELLED);
    expect($secondReservation->fresh()->status)->toBe(ReservationStatus::READY);
    expect($secondReservation->fresh()->copy_id)->toBe($copy->id);
});

test('a cancelled reservation cannot be cancelled again', function () {
    $reservation = Reservation::factory()->create(['status' => ReservationStatus::CANCELLED]);

    app(CancelReservationAction::class)->execute($reservation);
})->throws(ReservationNotAllowedException::class);

test('expired ready reservations release their copy and promote the next reservation', function () {
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create();

    $firstInLine = subscribedMember();
    $secondInLine = subscribedMember();

    $firstReservation = app(CreateReservationAction::class)->execute($firstInLine, $copy->book, $branch);
    $secondReservation = app(CreateReservationAction::class)->execute($secondInLine, $copy->book, $branch);

    $firstReservation->update(['expires_at' => now()->subDay()]);

    (new ExpireReservationsJob)->handle();

    expect($firstReservation->fresh()->status)->toBe(ReservationStatus::EXPIRED);
    expect($secondReservation->fresh()->status)->toBe(ReservationStatus::READY);
    expect($secondReservation->fresh()->copy_id)->toBe($copy->id);
});
