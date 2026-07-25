<?php

declare(strict_types=1);

use App\Models\Book;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user with books.view can load the full catalog pages over HTTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $this->actingAs($user)->get(route('books.index'))->assertSuccessful();
    $this->actingAs($user)->get(route('authors.index'))->assertSuccessful();
    $this->actingAs($user)->get(route('categories.index'))->assertSuccessful();
    $this->actingAs($user)->get(route('publishers.index'))->assertSuccessful();
    $this->actingAs($user)->get(route('collections.index'))->assertSuccessful();
});

test('a user with books.view can load a book detail page over HTTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    $book = Book::factory()->create();

    $this->actingAs($user)->get(route('books.show', $book))->assertSuccessful();
});

test('a user without books.view is forbidden from the book detail page over HTTP', function () {
    $user = User::factory()->create();
    $book = Book::factory()->create();

    $this->actingAs($user)->get(route('books.show', $book))->assertForbidden();
});
