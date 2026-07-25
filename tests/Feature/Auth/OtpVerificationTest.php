<?php

declare(strict_types=1);

use App\Actions\Auth\GenerateOtpCodeAction;
use App\Enums\UserStatus;
use App\Livewire\Auth\VerifyOtp;
use App\Models\User;
use Livewire\Livewire;

test('an inactive user can verify their otp code and is activated', function () {
    $user = User::factory()->inactive()->create();
    $otpCode = app(GenerateOtpCodeAction::class)->execute($user);

    Livewire::actingAs($user)
        ->test(VerifyOtp::class)
        ->set('code', $otpCode->code)
        ->call('verify')
        ->assertRedirect(route('dashboard'));

    $user->refresh();

    expect($user->status)->toBe(UserStatus::ACTIVE);
    expect($user->email_verified_at)->not->toBeNull();
});

test('an invalid otp code shows an error and does not activate the account', function () {
    $user = User::factory()->inactive()->create();
    app(GenerateOtpCodeAction::class)->execute($user);

    Livewire::actingAs($user)
        ->test(VerifyOtp::class)
        ->set('code', '000000')
        ->call('verify')
        ->assertHasErrors(['code']);

    expect($user->refresh()->status)->toBe(UserStatus::INACTIVE);
});

test('an expired otp code shows an error', function () {
    $user = User::factory()->inactive()->create();
    $otpCode = app(GenerateOtpCodeAction::class)->execute($user);
    $otpCode->update(['expires_at' => now()->subMinute()]);

    Livewire::actingAs($user)
        ->test(VerifyOtp::class)
        ->set('code', $otpCode->code)
        ->call('verify')
        ->assertHasErrors(['code']);
});

test('resending generates a new code and invalidates the previous one', function () {
    $user = User::factory()->inactive()->create();
    $firstCode = app(GenerateOtpCodeAction::class)->execute($user);

    Livewire::actingAs($user)
        ->test(VerifyOtp::class)
        ->call('resend');

    expect($firstCode->fresh()->is_used)->toBeTrue();
    expect($user->otpCodes()->where('is_used', false)->count())->toBe(1);
});

test('resending is throttled with a cooldown', function () {
    $user = User::factory()->inactive()->create();
    app(GenerateOtpCodeAction::class)->execute($user);

    $component = Livewire::actingAs($user)->test(VerifyOtp::class);

    $component->call('resend');
    $component->call('resend')->assertDispatched('toast', type: 'warning');

    expect($user->otpCodes()->count())->toBe(2);
});

test('resending sets the cooldown and dispatches a browser event', function () {
    $user = User::factory()->inactive()->create();
    app(GenerateOtpCodeAction::class)->execute($user);

    Livewire::actingAs($user)
        ->test(VerifyOtp::class)
        ->call('resend')
        ->assertSet('resendCooldownSeconds', 60)
        ->assertDispatched('otp-resent');
});

test('resending shows a confirmation toast', function () {
    $user = User::factory()->inactive()->create();
    app(GenerateOtpCodeAction::class)->execute($user);

    Livewire::actingAs($user)
        ->test(VerifyOtp::class)
        ->call('resend')
        ->assertDispatched('toast', message: 'Un nouveau code vous a été envoyé par e-mail.', type: 'success');
});

test('reloading the otp screen mid-cooldown reflects the remaining time', function () {
    $user = User::factory()->inactive()->create();
    app(GenerateOtpCodeAction::class)->execute($user);

    Livewire::actingAs($user)->test(VerifyOtp::class)->call('resend');

    Livewire::actingAs($user)
        ->test(VerifyOtp::class)
        ->assertSet('resendCooldownSeconds', fn (int $seconds) => $seconds > 0 && $seconds <= 60);
});

test('an already active user is redirected away from the otp screen', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(VerifyOtp::class)
        ->assertRedirect(route('dashboard'));
});
