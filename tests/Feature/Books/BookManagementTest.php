<?php

declare(strict_types=1);

use App\Livewire\Books\Index;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without books.view cannot access the catalog', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertForbidden();
});

test('a user with books.manage can create a book', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'books.manage');

    $author = Author::factory()->create();
    $category = Category::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->set('author_id', $author->id)
        ->set('category_id', $category->id)
        ->set('title', 'Les Misérables')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('books', [
        'title' => 'Les Misérables',
        'author_id' => $author->id,
        'category_id' => $category->id,
    ]);
});

test('a user with only books.view cannot create a book', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->assertForbidden();
});

test('creating a book requires an author and a category', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'books.manage');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('create')
        ->set('title', 'Untitled')
        ->call('save')
        ->assertHasErrors(['author_id', 'category_id']);
});

test('the book form marks the required fields with an asterisk', function () {
    // Regression guard: title, author_id and category_id are required in validate() but the
    // labels never carried the red asterisk, so the form silently disagreed with itself.
    $user = User::factory()->create();
    $user->givePermissionTo('books.view', 'books.manage');

    $html = Livewire::actingAs($user)->test(Index::class)->call('create')->html();

    foreach (['title', 'author_id', 'category_id'] as $field) {
        preg_match('/for="'.$field.'".*?<\/label>/s', $html, $match);
        expect($match[0] ?? '')->toContain('*');
    }

    // "ISBN" is nullable — its label must stay bare.
    preg_match('/for="isbn".*?<\/label>/s', $html, $isbnLabel);
    expect($isbnLabel[0] ?? '')->not->toContain('*');
});

test('the catalog search finds a book by title', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    Book::factory()->create(['title' => 'Voyage au centre de la Terre']);
    Book::factory()->create(['title' => 'Vingt mille lieues sous les mers']);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('search', 'centre de la Terre')
        ->assertSee('Voyage au centre de la Terre')
        ->assertDontSee('Vingt mille lieues sous les mers');
});

test('a super admin can archive a book', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $book = Book::factory()->create();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('delete', $book->id);

    $this->assertSoftDeleted($book);
});

test('the default cover placeholder points at a file that actually exists on disk', function () {
    // Regression guard: the accessor pointed at public/images/default-cover.png, a file that never
    // existed, so every book without an uploaded cover rendered a broken image everywhere in the app.
    // Static assets under public/ aren't routed through the app, so this checks the filesystem
    // directly rather than requesting the URL through the test HTTP client.
    $book = Book::factory()->create();

    expect($book->cover_url)->toContain('default-cover');

    $path = parse_url($book->cover_url, PHP_URL_PATH);
    expect(public_path(mb_ltrim((string) $path, '/')))->toBeFile();
});
