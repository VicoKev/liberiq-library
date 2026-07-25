<?php

declare(strict_types=1);

use App\Jobs\ImportBooksJob;
use App\Livewire\Books\Import;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Notifications\BookImportCompletedNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a user without books.manage cannot access the import page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Import::class)
        ->assertForbidden();
});

test('a user with books.manage can load the import page over HTTP', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.manage');

    $this->actingAs($user)->get(route('books.import'))->assertSuccessful();
});

test('the import route is not swallowed by the book detail wildcard route', function () {
    // A user with books.manage but not books.view would be forbidden on the book
    // detail route (which requires books.view), so a 200 here proves /books/import
    // resolved to the Import component and not to /books/{book} with id "import".
    $user = User::factory()->create();
    $user->givePermissionTo('books.manage');

    $this->actingAs($user)->get('/books/import')->assertOk();
});

test('a user with books.manage can upload a valid CSV and it dispatches the import job', function () {
    Bus::fake();

    $user = User::factory()->create();
    $user->givePermissionTo('books.manage');

    $csv = "title,author_first_name,author_last_name,category\nLes Misérables,Victor,Hugo,Roman\nGerminal,Émile,Zola,Roman\n";
    $file = UploadedFile::fake()->createWithContent('catalogue.csv', $csv);

    Livewire::actingAs($user)
        ->test(Import::class)
        ->set('csvFile', $file)
        ->call('import')
        ->assertHasNoErrors();

    Bus::assertDispatched(ImportBooksJob::class);
});

test('a CSV missing required columns is rejected', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.manage');

    $csv = "title,author\nLes Misérables,Victor Hugo\n";
    $file = UploadedFile::fake()->createWithContent('catalogue.csv', $csv);

    Livewire::actingAs($user)
        ->test(Import::class)
        ->set('csvFile', $file)
        ->call('import')
        ->assertHasErrors(['csvFile']);
});

test('the import job creates authors, categories and books from valid rows', function () {
    Notification::fake();

    $importer = User::factory()->create();

    $rows = [
        ['title' => 'Les Misérables', 'author_first_name' => 'Victor', 'author_last_name' => 'Hugo', 'category' => 'Roman'],
    ];

    (new ImportBooksJob($rows, $importer))->handle();

    $this->assertDatabaseHas('authors', ['first_name' => 'Victor', 'last_name' => 'Hugo']);
    $this->assertDatabaseHas('categories', ['name' => 'Roman']);
    $this->assertDatabaseHas('books', ['title' => 'Les Misérables']);

    Notification::assertSentTo(
        $importer,
        BookImportCompletedNotification::class,
        fn (BookImportCompletedNotification $notification) => $notification->toArray($importer)['imported_count'] === 1
            && $notification->toArray($importer)['error_count'] === 0,
    );
});

test('the import job collects errors for invalid rows and still notifies the importer', function () {
    Notification::fake();

    $importer = User::factory()->create();

    $rows = [
        ['title' => '', 'author_first_name' => 'Victor', 'author_last_name' => 'Hugo', 'category' => 'Roman'],
    ];

    (new ImportBooksJob($rows, $importer))->handle();

    expect(Book::query()->count())->toBe(0)
        ->and(Author::query()->count())->toBe(0)
        ->and(Category::query()->count())->toBe(0);

    Notification::assertSentTo(
        $importer,
        BookImportCompletedNotification::class,
        fn (BookImportCompletedNotification $notification) => $notification->toArray($importer)['imported_count'] === 0
            && $notification->toArray($importer)['error_count'] === 1,
    );
});
