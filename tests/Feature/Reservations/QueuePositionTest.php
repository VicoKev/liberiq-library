<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservationAction;
use App\Enums\CopyStatus;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\Reservation;

test('a pending reservation reports its position in the FIFO queue', function () {
    // requested_at only has second-level precision, so the requests are spaced out in time —
    // otherwise they'd tie and this wouldn't actually exercise the ordering.
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create(['status' => CopyStatus::BORROWED]);

    $first = app(CreateReservationAction::class)->execute(subscribedMember(), $copy->book, $branch);
    $this->travel(1)->seconds();
    $second = app(CreateReservationAction::class)->execute(subscribedMember(), $copy->book, $branch);
    $this->travel(1)->seconds();
    $third = app(CreateReservationAction::class)->execute(subscribedMember(), $copy->book, $branch);

    expect($first->fresh()->queue_position)->toBe(1)
        ->and($second->fresh()->queue_position)->toBe(2)
        ->and($third->fresh()->queue_position)->toBe(3);
});

test('a ready reservation has no queue position', function () {
    $reservation = Reservation::factory()->ready()->create();

    expect($reservation->queue_position)->toBeNull();
});

test('the queue position is scoped per book and branch', function () {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $copyA = Copy::factory()->for($branchA)->create(['status' => CopyStatus::BORROWED]);
    $copyB = Copy::factory()->for($branchB)->create(['status' => CopyStatus::BORROWED]);

    app(CreateReservationAction::class)->execute(subscribedMember(), $copyA->book, $branchA);
    $onlyInLineAtBranchB = app(CreateReservationAction::class)->execute(subscribedMember(), $copyB->book, $branchB);

    expect($onlyInLineAtBranchB->fresh()->queue_position)->toBe(1);
});
