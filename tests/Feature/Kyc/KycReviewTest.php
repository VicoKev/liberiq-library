<?php

declare(strict_types=1);

use App\Actions\Kyc\ApproveKycAction;
use App\Actions\Kyc\RejectKycAction;
use App\Enums\KycVerificationStatus;
use App\Exceptions\Kyc\KycReviewException;
use App\Livewire\Kyc\Index;
use App\Models\KycVerification;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without kyc.review cannot access the kyc queue', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('approving a pending kyc verification marks it approved', function () {
    $reviewer = User::factory()->create();
    $kycVerification = KycVerification::factory()->pending()->create();

    $approved = app(ApproveKycAction::class)->execute($kycVerification, $reviewer);

    expect($approved->status)->toBe(KycVerificationStatus::APPROVED);
    expect($approved->reviewed_by)->toBe($reviewer->id);
    expect($approved->reviewed_at)->not->toBeNull();
});

test('an already reviewed kyc verification cannot be approved again', function () {
    $reviewer = User::factory()->create();
    $kycVerification = KycVerification::factory()->create();

    app(ApproveKycAction::class)->execute($kycVerification, $reviewer);
})->throws(KycReviewException::class);

test('rejecting a pending kyc verification requires a reason', function () {
    $reviewer = User::factory()->create();
    $kycVerification = KycVerification::factory()->pending()->create();

    $rejected = app(RejectKycAction::class)->execute($kycVerification, $reviewer, 'Document illisible');

    expect($rejected->status)->toBe(KycVerificationStatus::REJECTED);
    expect($rejected->rejection_reason)->toBe('Document illisible');
});

test('the staff can approve a kyc verification from the queue screen', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('kyc.review');
    $kycVerification = KycVerification::factory()->pending()->create();

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->call('approve', $kycVerification->id)
        ->assertHasNoErrors()
        ->assertDispatched('toast', message: 'Dossier approuvé.', type: 'success');

    expect($kycVerification->fresh()->status)->toBe(KycVerificationStatus::APPROVED);
});

test('the staff can reject a kyc verification with a reason from the queue screen', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('kyc.review');
    $kycVerification = KycVerification::factory()->pending()->create();

    Livewire::actingAs($staff)
        ->test(Index::class)
        ->call('startRejecting', $kycVerification->id)
        ->set('rejectionReason', 'Photo floue')
        ->call('confirmReject')
        ->assertHasNoErrors()
        ->assertDispatched('toast', message: 'Dossier rejeté.', type: 'success');

    expect($kycVerification->fresh()->status)->toBe(KycVerificationStatus::REJECTED);
    expect($kycVerification->fresh()->rejection_reason)->toBe('Photo floue');
});
