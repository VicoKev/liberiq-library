<?php

declare(strict_types=1);

use App\Actions\Books\ExportBooksToCsvAction;
use App\Enums\CopyStatus;
use App\Livewire\Books\Index;
use App\Models\Book;
use App\Models\Category;
use App\Models\Copy;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the category filter narrows the catalog to matching books', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $fiction = Category::factory()->create();
    $poetry = Category::factory()->create();
    Book::factory()->for($fiction)->create(['title' => 'Les Misérables']);
    Book::factory()->for($poetry)->create(['title' => 'Les Fleurs du mal']);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('categoryFilter', $fiction->id)
        ->assertSee('Les Misérables')
        ->assertDontSee('Les Fleurs du mal');
});

test('the language filter narrows the catalog to matching books', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    Book::factory()->create(['title' => 'Notre-Dame de Paris', 'language' => 'fr']);
    Book::factory()->create(['title' => 'Wuthering Heights', 'language' => 'en']);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('languageFilter', 'en')
        ->assertSee('Wuthering Heights')
        ->assertDontSee('Notre-Dame de Paris');
});

test('the availability filter shows only available books', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $availableBook = Book::factory()->create(['title' => 'Le Comte de Monte-Cristo']);
    Copy::factory()->for($availableBook)->create(['status' => CopyStatus::AVAILABLE]);

    $unavailableBook = Book::factory()->create(['title' => 'Les Trois Mousquetaires']);
    Copy::factory()->for($unavailableBook)->create(['status' => CopyStatus::BORROWED]);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('availabilityFilter', 'available')
        ->assertSee('Le Comte de Monte-Cristo')
        ->assertDontSee('Les Trois Mousquetaires');
});

test('the availability filter shows only unavailable books', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $availableBook = Book::factory()->create(['title' => 'Le Comte de Monte-Cristo']);
    Copy::factory()->for($availableBook)->create(['status' => CopyStatus::AVAILABLE]);

    $unavailableBook = Book::factory()->create(['title' => 'Les Trois Mousquetaires']);
    Copy::factory()->for($unavailableBook)->create(['status' => CopyStatus::BORROWED]);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('availabilityFilter', 'unavailable')
        ->assertSee('Les Trois Mousquetaires')
        ->assertDontSee('Le Comte de Monte-Cristo');
});

test('filters combine with the text search', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    $category = Category::factory()->create();
    Book::factory()->for($category)->create(['title' => 'Candide', 'language' => 'fr']);
    Book::factory()->create(['title' => 'Candide en anglais', 'language' => 'en']);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('search', 'Candide')
        ->set('categoryFilter', $category->id)
        ->assertSee('Candide')
        ->assertDontSee('Candide en anglais');
});

test('changing a filter resets pagination to the first page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    Book::factory()->count(13)->create();

    $component = Livewire::actingAs($user)
        ->test(Index::class)
        ->call('nextPage');

    expect($component->get('paginators')['page'])->toBe(2);

    $component->set('categoryFilter', Category::factory()->create()->id);

    expect($component->get('paginators')['page'])->toBe(1);
});

test('exporting the catalog respects the active filters', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');

    Book::factory()->create(['title' => 'Notre-Dame de Paris', 'language' => 'fr']);
    Book::factory()->create(['title' => 'Wuthering Heights', 'language' => 'en']);

    $testable = Livewire::actingAs($user)->test(Index::class)->set('languageFilter', 'en');
    $response = $testable->instance()->exportCsv(app(ExportBooksToCsvAction::class));

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('Wuthering Heights')
        ->not->toContain('Notre-Dame de Paris');
});
