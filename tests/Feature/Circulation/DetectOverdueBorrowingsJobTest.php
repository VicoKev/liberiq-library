<?php

declare(strict_types=1);

use App\Enums\BorrowingStatus;
use App\Events\BorrowingOverdueDetected;
use App\Jobs\DetectOverdueBorrowingsJob;
use App\Models\Borrowing;
use Illuminate\Support\Facades\Event;

test('it flags active borrowings past their due date as overdue', function () {
    Event::fake([BorrowingOverdueDetected::class]);

    $overdue = Borrowing::factory()->create([
        'status' => BorrowingStatus::ACTIVE,
        'due_at' => now()->subDays(3),
        'is_overdue' => false,
    ]);

    $notYetDue = Borrowing::factory()->create([
        'status' => BorrowingStatus::ACTIVE,
        'due_at' => now()->addDays(3),
        'is_overdue' => false,
    ]);

    $alreadyReturned = Borrowing::factory()->returned()->create([
        'due_at' => now()->subDays(3),
    ]);

    (new DetectOverdueBorrowingsJob)->handle();

    expect($overdue->fresh()->status)->toBe(BorrowingStatus::OVERDUE);
    expect($overdue->fresh()->is_overdue)->toBeTrue();
    expect($notYetDue->fresh()->status)->toBe(BorrowingStatus::ACTIVE);
    expect($alreadyReturned->fresh()->status)->toBe(BorrowingStatus::RETURNED);

    Event::assertDispatched(BorrowingOverdueDetected::class, fn ($event) => $event->borrowing->is($overdue));
    Event::assertNotDispatched(BorrowingOverdueDetected::class, fn ($event) => $event->borrowing->is($notYetDue));
});

test('it does not re-flag a borrowing that is already marked overdue', function () {
    Event::fake([BorrowingOverdueDetected::class]);

    $borrowing = Borrowing::factory()->overdue()->create();

    (new DetectOverdueBorrowingsJob)->handle();

    Event::assertNotDispatched(BorrowingOverdueDetected::class);
});
