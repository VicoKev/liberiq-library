<?php

declare(strict_types=1);

use App\Livewire\Books\Show as BooksShow;
use App\Livewire\Wishlist\Index as WishlistIndex;
use App\Models\Book;
use App\Models\WishlistItem;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a member can add a book to their wishlist from the book page', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $book = Book::factory()->create();

    Livewire::actingAs($member)
        ->test(BooksShow::class, ['book' => $book])
        ->call('toggleWishlist', $book->id)
        ->assertDispatched('toast', type: 'success');

    $this->assertDatabaseHas('wishlist_items', ['user_id' => $member->id, 'book_id' => $book->id]);
});

test('toggling wishlist twice removes the book again', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $book = Book::factory()->create();

    $component = Livewire::actingAs($member)->test(BooksShow::class, ['book' => $book]);
    $component->call('toggleWishlist', $book->id);
    $component->call('toggleWishlist', $book->id);

    $this->assertDatabaseMissing('wishlist_items', ['user_id' => $member->id, 'book_id' => $book->id]);
});

test('a book cannot be wishlisted twice by the same member', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $book = Book::factory()->create();
    WishlistItem::factory()->for($member)->for($book)->create();

    Livewire::actingAs($member)
        ->test(BooksShow::class, ['book' => $book])
        ->call('toggleWishlist', $book->id);

    expect(WishlistItem::query()->where('user_id', $member->id)->where('book_id', $book->id)->count())->toBe(0);
});

test('a member only sees their own wishlist', function () {
    $member = subscribedMember();
    $otherMember = subscribedMember();

    $ownBook = Book::factory()->create();
    $otherBook = Book::factory()->create();
    WishlistItem::factory()->for($member)->for($ownBook)->create();
    WishlistItem::factory()->for($otherMember)->for($otherBook)->create();

    Livewire::actingAs($member)
        ->test(WishlistIndex::class)
        ->assertSee($ownBook->title)
        ->assertDontSee($otherBook->title);
});

test('the wishlist page renders over HTTP for an active member', function () {
    $member = subscribedMember();

    $this->actingAs($member)->get(route('wishlist.index'))->assertSuccessful();
});

test('removing a wishlist item from the wishlist page deletes it', function () {
    $member = subscribedMember();
    $book = Book::factory()->create();
    $wishlistItem = WishlistItem::factory()->for($member)->for($book)->create();

    Livewire::actingAs($member)
        ->test(WishlistIndex::class)
        ->call('toggleWishlist', $book->id)
        ->assertDispatched('toast', type: 'success');

    $this->assertModelMissing($wishlistItem);
});

test('a user cannot remove another members wishlist item via a crafted book id', function () {
    $member = subscribedMember();
    $otherMember = subscribedMember();
    $book = Book::factory()->create();
    WishlistItem::factory()->for($otherMember)->for($book)->create();

    Livewire::actingAs($member)
        ->test(WishlistIndex::class)
        ->call('toggleWishlist', $book->id);

    $this->assertDatabaseHas('wishlist_items', ['user_id' => $otherMember->id, 'book_id' => $book->id]);
    $this->assertDatabaseHas('wishlist_items', ['user_id' => $member->id, 'book_id' => $book->id]);
});
