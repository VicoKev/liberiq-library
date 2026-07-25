<?php

declare(strict_types=1);

use App\Actions\Kyc\SubmitKycVerificationAction;
use App\Enums\KycVerificationStatus;
use App\Exceptions\Kyc\KycSubmissionException;
use App\Livewire\Kyc\Submit;
use App\Models\KycVerification;
use App\Models\User;
use Livewire\Livewire;

test('a member can submit their kyc documents', function () {
    $user = User::factory()->create();

    $kycVerification = app(SubmitKycVerificationAction::class)->execute(
        $user,
        fakeIdImage('front.png'),
        fakeIdImage('back.png'),
        fakeIdImage('selfie.png'),
    );

    expect($kycVerification->status)->toBe(KycVerificationStatus::PENDING);
    expect($kycVerification->user_id)->toBe($user->id);
    expect($kycVerification->getFirstMediaUrl('id_front'))->not->toBeEmpty();
    expect($kycVerification->getFirstMediaUrl('id_back'))->not->toBeEmpty();
    expect($kycVerification->getFirstMediaUrl('selfie'))->not->toBeEmpty();
});

test('a member cannot submit again while a dossier is pending', function () {
    $user = User::factory()->create();
    KycVerification::factory()->pending()->for($user)->create();

    app(SubmitKycVerificationAction::class)->execute(
        $user,
        fakeIdImage('front.png'),
        fakeIdImage('back.png'),
        fakeIdImage('selfie.png'),
    );
})->throws(KycSubmissionException::class);

test('a member cannot resubmit once approved', function () {
    $user = User::factory()->create();
    KycVerification::factory()->for($user)->create();

    app(SubmitKycVerificationAction::class)->execute(
        $user,
        fakeIdImage('front.png'),
        fakeIdImage('back.png'),
        fakeIdImage('selfie.png'),
    );
})->throws(KycSubmissionException::class);

test('a member can resubmit after a rejection, which clears the previous rejection reason', function () {
    $user = User::factory()->create();
    $existing = KycVerification::factory()->rejected()->for($user)->create(['rejection_reason' => 'Photo floue']);

    $kycVerification = app(SubmitKycVerificationAction::class)->execute(
        $user,
        fakeIdImage('front.png'),
        fakeIdImage('back.png'),
        fakeIdImage('selfie.png'),
    );

    expect($kycVerification->id)->toBe($existing->id);
    expect($kycVerification->status)->toBe(KycVerificationStatus::PENDING);
    expect($kycVerification->rejection_reason)->toBeNull();
});

test('a member can submit their kyc documents from the submission page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Submit::class)
        ->set('idFront', fakeIdImage('front.png'))
        ->set('idBack', fakeIdImage('back.png'))
        ->set('selfie', fakeIdImage('selfie.png'))
        ->call('submit')
        ->assertHasNoErrors();

    expect(KycVerification::query()->where('user_id', $user->id)->first()?->status)->toBe(KycVerificationStatus::PENDING);
});

test('the submission page requires all three documents', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Submit::class)
        ->call('submit')
        ->assertHasErrors(['idFront', 'idBack', 'selfie']);
});

test('the kyc submission page renders over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('kyc.submit'))->assertSuccessful();
});

test('selecting a document shows a live preview using its temporary upload url', function () {
    // Regression guard: previewing via a client-side blob URL in Alpine state got wiped out
    // whenever Livewire re-rendered/morphed the DOM after the background upload finished.
    // Livewire's own temporaryUrl() is driven by server state, so it survives that re-render.
    $user = User::factory()->create();

    $html = Livewire::actingAs($user)
        ->test(Submit::class)
        ->set('idFront', fakeIdImage('front.png'))
        ->html();

    expect($html)->toContain('livewire/preview-file');
});
