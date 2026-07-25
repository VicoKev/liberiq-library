<?php

declare(strict_types=1);

use App\Enums\BorrowingStatus;
use App\Events\BorrowingDueSoonDetected;
use App\Jobs\SendDueSoonRemindersJob;
use App\Models\Borrowing;
use Illuminate\Support\Facades\Event;

test('it reminds members whose borrowing is due in exactly the configured number of days', function () {
    Event::fake([BorrowingDueSoonDetected::class]);

    $dueSoon = Borrowing::factory()->create([
        'status' => BorrowingStatus::ACTIVE,
        'due_at' => now()->addDays(2),
        'due_soon_reminder_sent_at' => null,
    ]);

    $dueLater = Borrowing::factory()->create([
        'status' => BorrowingStatus::ACTIVE,
        'due_at' => now()->addDays(5),
        'due_soon_reminder_sent_at' => null,
    ]);

    $alreadyOverdue = Borrowing::factory()->overdue()->create();

    (new SendDueSoonRemindersJob)->handle();

    expect($dueSoon->fresh()->due_soon_reminder_sent_at)->not->toBeNull();

    Event::assertDispatched(BorrowingDueSoonDetected::class, fn ($event) => $event->borrowing->is($dueSoon));
    Event::assertNotDispatched(BorrowingDueSoonDetected::class, fn ($event) => $event->borrowing->is($dueLater));
    Event::assertNotDispatched(BorrowingDueSoonDetected::class, fn ($event) => $event->borrowing->is($alreadyOverdue));
});

test('it does not remind a borrowing twice', function () {
    Event::fake([BorrowingDueSoonDetected::class]);

    Borrowing::factory()->create([
        'status' => BorrowingStatus::ACTIVE,
        'due_at' => now()->addDays(2),
        'due_soon_reminder_sent_at' => now(),
    ]);

    (new SendDueSoonRemindersJob)->handle();

    Event::assertNotDispatched(BorrowingDueSoonDetected::class);
});

test('extending a borrowing allows a fresh reminder for the new due date', function () {
    $borrowing = Borrowing::factory()->create([
        'status' => BorrowingStatus::ACTIVE,
        'due_at' => now()->addDays(2),
        'due_soon_reminder_sent_at' => now(),
        'extensions_count' => 0,
        'max_extensions' => 2,
    ]);

    app(App\Actions\Circulation\ExtendBorrowingAction::class)->execute($borrowing);

    expect($borrowing->fresh()->due_soon_reminder_sent_at)->toBeNull();
});
