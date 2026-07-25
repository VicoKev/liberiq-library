<?php

declare(strict_types=1);

use App\Actions\Circulation\CreateBorrowingAction;
use App\Livewire\Books\Show;
use App\Models\Book;
use App\Models\Copy;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('the book page recommends other books borrowed by the same readers', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    $staff = User::factory()->create();

    $mainBook = Book::factory()->create();
    $mainCopy = Copy::factory()->for($mainBook)->create();

    $coBorrowedBook = Book::factory()->create(['title' => 'Ouvrage co-emprunté']);
    $coBorrowedCopy = Copy::factory()->for($coBorrowedBook)->create();

    $unrelatedBook = Book::factory()->create(['title' => 'Ouvrage sans lien']);

    $reader = subscribedMember();
    app(CreateBorrowingAction::class)->execute($reader, $mainCopy, $staff);
    app(CreateBorrowingAction::class)->execute($reader, $coBorrowedCopy, $staff);

    $html = Livewire::actingAs($user)->test(Show::class, ['book' => $mainBook])->html();

    expect($html)->toContain('Ouvrage co-emprunté')
        ->not->toContain('Ouvrage sans lien');
});

test('a book with no borrowing history has no recommendations', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    $book = Book::factory()->create();

    Livewire::actingAs($user)
        ->test(Show::class, ['book' => $book])
        ->assertDontSee(__('Les lecteurs ont aussi emprunté'));
});

test('the book itself never appears in its own recommendations', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    $staff = User::factory()->create();

    $book = Book::factory()->create(['title' => 'Le Livre Principal']);
    $copy = Copy::factory()->for($book)->create();

    $reader = subscribedMember();
    app(CreateBorrowingAction::class)->execute($reader, $copy, $staff);

    $component = Livewire::actingAs($user)->test(Show::class, ['book' => $book]);

    expect($component->instance()->getRecommendedBooksProperty())->toBeEmpty();
});

test('recommendations are ranked by how many readers share both books', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    $staff = User::factory()->create();

    $mainBook = Book::factory()->create();
    $popularCoBorrow = Book::factory()->create(['title' => 'Le plus populaire']);
    $rareCoBorrow = Book::factory()->create(['title' => 'Le moins populaire']);

    $mainCopies = Copy::factory()->for($mainBook)->count(2)->create();
    $popularCopies = Copy::factory()->for($popularCoBorrow)->count(2)->create();
    $rareCopy = Copy::factory()->for($rareCoBorrow)->create();

    $readerOne = subscribedMember();
    app(CreateBorrowingAction::class)->execute($readerOne, $mainCopies[0], $staff);
    app(CreateBorrowingAction::class)->execute($readerOne, $popularCopies[0], $staff);

    $readerTwo = subscribedMember();
    app(CreateBorrowingAction::class)->execute($readerTwo, $mainCopies[1], $staff);
    app(CreateBorrowingAction::class)->execute($readerTwo, $popularCopies[1], $staff);
    app(CreateBorrowingAction::class)->execute($readerTwo, $rareCopy, $staff);

    $component = Livewire::actingAs($user)->test(Show::class, ['book' => $mainBook]);
    $recommended = $component->instance()->getRecommendedBooksProperty()->pluck('title')->all();

    expect($recommended)->toBe(['Le plus populaire', 'Le moins populaire']);
});
