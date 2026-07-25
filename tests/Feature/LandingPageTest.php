<?php

declare(strict_types=1);

use App\Models\User;

test('the landing page shows a theme toggle and links to login and register', function () {
    $response = $this->get('/');

    $response->assertSuccessful();
    $response->assertSee(route('login'), false);
    $response->assertSee(route('register'), false);
    $response->assertSee('Basculer le thème sombre/clair');
});

test('the landing page loads Livewire assets so the theme toggle actually works', function () {
    // Regression guard: this page has no Livewire component on it, so Livewire (which bundles
    // Alpine.js) is only present because of explicit @livewireStyles/@livewireScripts directives.
    // Without them, the toggle's x-data/x-on attributes are inert.
    $response = $this->get('/');

    $response->assertSee('livewire.js', false);
});

test('the landing page highlights the core features', function () {
    $this->get('/')
        ->assertSee(__('Catalogue'))
        ->assertSee(__('Circulation'))
        ->assertSee(__('Réservations & calendrier'))
        ->assertSee(__('Statistiques'));
});

test('an authenticated user is redirected away from the landing page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
});
