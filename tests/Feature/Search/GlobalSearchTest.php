<?php

declare(strict_types=1);

use App\Livewire\Search\GlobalSearch;
use App\Models\Book;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user with books.view finds matching books', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    Book::factory()->create(['title' => 'Notre-Dame de Paris']);
    Book::factory()->create(['title' => 'Vingt mille lieues sous les mers']);

    Livewire::actingAs($user)
        ->test(GlobalSearch::class)
        ->set('query', 'Notre-Dame')
        ->assertSee('Notre-Dame de Paris')
        ->assertDontSee('Vingt mille lieues sous les mers');
});

test('a user without books.view sees no results', function () {
    $user = User::factory()->create();

    Book::factory()->create(['title' => 'Notre-Dame de Paris']);

    Livewire::actingAs($user)
        ->test(GlobalSearch::class)
        ->set('query', 'Notre-Dame')
        ->assertDontSee('Notre-Dame de Paris');
});

test('an empty query shows no dropdown', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    Livewire::actingAs($user)
        ->test(GlobalSearch::class)
        ->assertSet('open', false);
});
