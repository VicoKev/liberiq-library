<?php

declare(strict_types=1);

use App\Actions\Circulation\CreateBorrowingAction;
use App\Actions\Circulation\ReturnBorrowingAction;
use App\Actions\Kyc\ApproveKycAction;
use App\Actions\Kyc\RejectKycAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Jobs\DetectOverdueBorrowingsJob;
use App\Jobs\ExpireReservationsJob;
use App\Jobs\SendDueSoonRemindersJob;
use App\Models\Branch;
use App\Models\Copy;
use App\Models\KycVerification;
use App\Models\User;
use App\Notifications\BorrowingConfirmedNotification;
use App\Notifications\BorrowingDueSoonNotification;
use App\Notifications\BorrowingOverdueNotification;
use App\Notifications\KycApprovedNotification;
use App\Notifications\KycRejectedNotification;
use App\Notifications\PenaltyAppliedNotification;
use App\Notifications\ReservationExpiredNotification;
use App\Notifications\ReservationReadyNotification;
use Illuminate\Support\Facades\Notification;

test('a member is notified when a borrowing is created', function () {
    Notification::fake();

    $member = subscribedMember();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);

    Notification::assertSentTo($member, BorrowingConfirmedNotification::class);
});

test('a member is notified when their borrowing becomes overdue', function () {
    Notification::fake();

    $member = subscribedMember();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    $borrowing->update(['due_at' => now()->subDay()]);

    (new DetectOverdueBorrowingsJob)->handle();

    Notification::assertSentTo($member, BorrowingOverdueNotification::class);
});

test('a member is notified when their borrowing is due soon', function () {
    Notification::fake();

    $member = subscribedMember();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    $borrowing->update(['due_at' => now()->addDays((int) config('circulation.due_soon_reminder_days'))]);

    (new SendDueSoonRemindersJob)->handle();

    Notification::assertSentTo($member, BorrowingDueSoonNotification::class);
});

test('a member is notified when their reservation becomes ready', function () {
    Notification::fake();

    $member = subscribedMember();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create();

    app(CreateReservationAction::class)->execute($member, $copy->book, $branch);

    Notification::assertSentTo($member, ReservationReadyNotification::class);
});

test('a member is notified when their reservation expires', function () {
    Notification::fake();

    $member = subscribedMember();
    $branch = Branch::factory()->create();
    $copy = Copy::factory()->for($branch)->create();

    $reservation = app(CreateReservationAction::class)->execute($member, $copy->book, $branch);
    $reservation->update(['expires_at' => now()->subDay()]);

    (new ExpireReservationsJob)->handle();

    Notification::assertSentTo($member, ReservationExpiredNotification::class);
});

test('a member is notified when their kyc verification is approved', function () {
    Notification::fake();

    $reviewer = User::factory()->create();
    $kycVerification = KycVerification::factory()->pending()->create();

    app(ApproveKycAction::class)->execute($kycVerification, $reviewer);

    Notification::assertSentTo($kycVerification->user, KycApprovedNotification::class);
});

test('a member is notified when their kyc verification is rejected', function () {
    Notification::fake();

    $reviewer = User::factory()->create();
    $kycVerification = KycVerification::factory()->pending()->create();

    app(RejectKycAction::class)->execute($kycVerification, $reviewer, 'Document illisible');

    Notification::assertSentTo($kycVerification->user, KycRejectedNotification::class);
});

test('a member is notified when a penalty is applied for a late return', function () {
    Notification::fake();

    $member = subscribedMember();
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();

    $borrowing = app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    $borrowing->update(['due_at' => now()->subDays(5)]);

    app(ReturnBorrowingAction::class)->execute($borrowing->fresh(), $staff);

    Notification::assertSentTo($member, PenaltyAppliedNotification::class);
});
