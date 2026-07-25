<?php

declare(strict_types=1);

use App\Livewire\Notifications\Bell;
use App\Models\KycVerification;
use App\Models\Penalty;
use App\Models\User;
use App\Notifications\BookImportCompletedNotification;
use App\Notifications\KycRejectedNotification;
use App\Notifications\PenaltyAppliedNotification;
use Livewire\Livewire;

test('the bell shows the unread notification count', function () {
    $user = User::factory()->create();
    $user->notify(new BookImportCompletedNotification(3, []));
    $user->notify(new BookImportCompletedNotification(1, ['Ligne 2 : erreur']));

    Livewire::actingAs($user)
        ->test(Bell::class)
        ->assertSee('2');
});

test('a user can mark a single notification as read', function () {
    $user = User::factory()->create();
    $user->notify(new BookImportCompletedNotification(3, []));
    $notificationId = $user->notifications()->sole()->id;

    Livewire::actingAs($user)
        ->test(Bell::class)
        ->call('markAsRead', $notificationId);

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});

test('a user can mark all notifications as read', function () {
    $user = User::factory()->create();
    $user->notify(new BookImportCompletedNotification(3, []));
    $user->notify(new BookImportCompletedNotification(1, []));

    Livewire::actingAs($user)
        ->test(Bell::class)
        ->call('markAllAsRead');

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});

test('the bell shows a real message for a kyc rejection, not a generic label', function () {
    $user = User::factory()->create();
    $kycVerification = KycVerification::factory()->rejected()->for($user)->create(['rejection_reason' => 'Photo floue']);
    $user->notify(new KycRejectedNotification($kycVerification));

    Livewire::actingAs($user)
        ->test(Bell::class)
        ->assertSee("Vérification d'identité rejetée : Photo floue")
        ->assertDontSee('>Notification<', false);
});

test('the bell shows a real message for a penalty notification', function () {
    $user = User::factory()->create();
    $penalty = Penalty::factory()->for($user)->create(['amount' => 900]);
    $user->notify(new PenaltyAppliedNotification($penalty));

    Livewire::actingAs($user)
        ->test(Bell::class)
        ->assertSee('Pénalité appliquée : 900');
});

test('a user only sees their own notifications', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherUser->notify(new BookImportCompletedNotification(3, []));

    Livewire::actingAs($user)
        ->test(Bell::class)
        ->assertSee('Aucune notification.');
});
