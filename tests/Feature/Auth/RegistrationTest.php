<?php

declare(strict_types=1);

use App\Enums\UserStatus;
use App\Livewire\Auth\Register;
use App\Models\User;
use App\Notifications\OtpCodeGenerated;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

test('a visitor can register and is redirected to otp verification', function () {
    Notification::fake();

    Livewire::test(Register::class)
        ->set('firstName', 'Ada')
        ->set('lastName', 'Lovelace')
        ->set('email', 'ada@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('register')
        ->assertRedirect(route('verify-otp'));

    $user = User::query()->where('email', 'ada@example.com')->sole();

    expect($user->status)->toBe(UserStatus::INACTIVE);
    expect($user->email_verified_at)->toBeNull();

    $this->assertAuthenticatedAs($user);

    Notification::assertSentTo($user, OtpCodeGenerated::class);
});

test('registration requires a unique email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    Livewire::test(Register::class)
        ->set('firstName', 'Ada')
        ->set('lastName', 'Lovelace')
        ->set('email', 'taken@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('register')
        ->assertHasErrors(['email']);
});

test('registration requires matching password confirmation', function () {
    Livewire::test(Register::class)
        ->set('firstName', 'Ada')
        ->set('lastName', 'Lovelace')
        ->set('email', 'ada@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'not-the-same')
        ->call('register')
        ->assertHasErrors(['password']);
});

test('registration is rate limited after too many attempts from the same IP', function () {
    RateLimiter::clear('register|127.0.0.1');

    for ($i = 0; $i < 5; $i++) {
        Livewire::test(Register::class)
            ->set('firstName', 'Ada')
            ->set('lastName', 'Lovelace')
            ->set('email', "ada{$i}@example.com")
            ->set('password', 'password123')
            ->set('password_confirmation', 'not-the-same')
            ->call('register');
    }

    Livewire::test(Register::class)
        ->set('firstName', 'Ada')
        ->set('lastName', 'Lovelace')
        ->set('email', 'ada-final@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('register')
        ->assertHasErrors(['email']);

    $this->assertDatabaseMissing('users', ['email' => 'ada-final@example.com']);
});
