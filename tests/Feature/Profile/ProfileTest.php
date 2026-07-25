<?php

declare(strict_types=1);

use App\Livewire\Profile\Edit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('a guest cannot access the profile page', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});

test('a user can view their own profile information', function () {
    $user = User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);

    Livewire::actingAs($user)
        ->test(Edit::class)
        ->assertSet('firstName', 'Ada')
        ->assertSet('lastName', 'Lovelace')
        ->assertSet('email', $user->email);
});

test('a user can update their profile information', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Edit::class)
        ->set('firstName', 'Grace')
        ->set('lastName', 'Hopper')
        ->set('email', 'grace@example.com')
        ->set('phone', '0102030405')
        ->call('updateProfile')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->first_name)->toBe('Grace')
        ->and($user->last_name)->toBe('Hopper')
        ->and($user->email)->toBe('grace@example.com');
});

test('updating the profile requires a unique email', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Edit::class)
        ->set('email', 'taken@example.com')
        ->call('updateProfile')
        ->assertHasErrors(['email']);
});

test('a user can update their password with the correct current password', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password')]);

    Livewire::actingAs($user)
        ->test(Edit::class)
        ->set('currentPassword', 'old-password')
        ->set('password', 'new-password123')
        ->set('password_confirmation', 'new-password123')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('new-password123', $user->refresh()->password))->toBeTrue();
});

test('updating the password fails with an incorrect current password', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password')]);

    Livewire::actingAs($user)
        ->test(Edit::class)
        ->set('currentPassword', 'wrong-password')
        ->set('password', 'new-password123')
        ->set('password_confirmation', 'new-password123')
        ->call('updatePassword')
        ->assertHasErrors(['currentPassword']);

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
});

test('a user can upload an avatar', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Edit::class)
        ->set('avatar', UploadedFile::fake()->createWithContent(
            'avatar.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        ))
        ->call('uploadAvatar')
        ->assertHasNoErrors();

    expect($user->fresh()->getFirstMediaUrl('avatar'))->not->toBeEmpty();
});

test('the profile page renders over HTTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('profile.edit'))->assertSuccessful();
});
