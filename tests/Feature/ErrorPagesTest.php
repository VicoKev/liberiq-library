<?php

declare(strict_types=1);

use App\Models\User;

test('a 404 page renders with the custom error layout', function () {
    $this->get('/this-route-does-not-exist')
        ->assertNotFound()
        ->assertSee('404')
        ->assertSee('Page introuvable');
});

test('a 403 page renders with the custom error layout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('branches.index'))
        ->assertForbidden()
        ->assertSee('403')
        ->assertSee('Accès refusé');
});
