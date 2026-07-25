<?php

declare(strict_types=1);

use App\Livewire\Authors\Index as AuthorsIndex;
use App\Livewire\Categories\Index as CategoriesIndex;
use App\Livewire\Collections\Index as CollectionsIndex;
use App\Livewire\Publishers\Index as PublishersIndex;
use App\Models\Publisher;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('books.view', 'books.manage');
});

test('a user with books.manage can create an author', function () {
    Livewire::actingAs($this->user)
        ->test(AuthorsIndex::class)
        ->call('create')
        ->set('first_name', 'Victor')
        ->set('last_name', 'Hugo')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('authors', ['first_name' => 'Victor', 'last_name' => 'Hugo']);
});

test('a user with books.manage can create a category', function () {
    Livewire::actingAs($this->user)
        ->test(CategoriesIndex::class)
        ->call('create')
        ->set('name', 'Science-fiction')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('categories', ['name' => 'Science-fiction']);
});

test('a user with books.manage can create a publisher', function () {
    Livewire::actingAs($this->user)
        ->test(PublishersIndex::class)
        ->call('create')
        ->set('name', 'Gallimard')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('publishers', ['name' => 'Gallimard']);
});

test('a user with books.manage can create a collection', function () {
    $publisher = Publisher::factory()->create();

    Livewire::actingAs($this->user)
        ->test(CollectionsIndex::class)
        ->call('create')
        ->set('name', 'Blanche')
        ->set('publisher_id', $publisher->id)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('collections', ['name' => 'Blanche', 'publisher_id' => $publisher->id]);
});

test('a user without books.view is forbidden from all reference-data screens', function () {
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)->test(AuthorsIndex::class)->assertForbidden();
    Livewire::actingAs($outsider)->test(CategoriesIndex::class)->assertForbidden();
    Livewire::actingAs($outsider)->test(PublishersIndex::class)->assertForbidden();
    Livewire::actingAs($outsider)->test(CollectionsIndex::class)->assertForbidden();
});
