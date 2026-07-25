<?php

declare(strict_types=1);

use App\Models\User;

test('a guest visiting the root URL sees the landing page', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertSee(__('Créer un compte'))
        ->assertSee(__('Se connecter'));
});

test('an authenticated user visiting the root URL is redirected to the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
});
