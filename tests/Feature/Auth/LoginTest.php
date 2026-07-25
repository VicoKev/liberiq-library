<?php

declare(strict_types=1);

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

test('a user can login with valid credentials', function () {
    $user = User::factory()->create(['password' => bcrypt('password123')]);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password123')
        ->call('authenticate')
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('a user cannot login with invalid credentials', function () {
    $user = User::factory()->create(['password' => bcrypt('password123')]);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('authenticate')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});

test('an inactive user is redirected to otp verification after login', function () {
    $user = User::factory()->inactive()->create(['password' => bcrypt('password123')]);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password123')
        ->call('authenticate')
        ->assertRedirect(route('verify-otp'));
});

test('a suspended user cannot login', function () {
    $user = User::factory()->suspended()->create(['password' => bcrypt('password123')]);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password123')
        ->call('authenticate')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});

test('login is rate limited after too many failed attempts', function () {
    $user = User::factory()->create(['password' => bcrypt('password123')]);

    RateLimiter::clear(mb_strtolower($user->email).'|127.0.0.1');

    for ($i = 0; $i < 5; $i++) {
        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'wrong-password')
            ->call('authenticate');
    }

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password123')
        ->call('authenticate')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});
