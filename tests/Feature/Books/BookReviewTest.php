<?php

declare(strict_types=1);

use App\Actions\Circulation\CreateBorrowingAction;
use App\Livewire\Books\Show;
use App\Models\Book;
use App\Models\Copy;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('a member who has borrowed a book can review it', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();
    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);

    Livewire::actingAs($member)
        ->test(Show::class, ['book' => $copy->book])
        ->set('rating', 4)
        ->set('reviewComment', 'Très bon livre.')
        ->call('submitReview')
        ->assertHasNoErrors()
        ->assertDispatched('toast', type: 'success');

    $this->assertDatabaseHas('reviews', [
        'book_id' => $copy->book->id,
        'user_id' => $member->id,
        'rating' => 4,
        'comment' => 'Très bon livre.',
    ]);
});

test('a member who never borrowed the book cannot review it', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $book = Book::factory()->create();

    Livewire::actingAs($member)
        ->test(Show::class, ['book' => $book])
        ->set('rating', 5)
        ->call('submitReview')
        ->assertDispatched('toast', type: 'error');

    $this->assertDatabaseMissing('reviews', ['book_id' => $book->id, 'user_id' => $member->id]);
});

test('a member cannot review the same book twice', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();
    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);
    Review::factory()->for($copy->book)->for($member)->create();

    Livewire::actingAs($member)
        ->test(Show::class, ['book' => $copy->book])
        ->set('rating', 3)
        ->call('submitReview')
        ->assertDispatched('toast', type: 'error');

    expect(Review::query()->where('book_id', $copy->book->id)->where('user_id', $member->id)->count())->toBe(1);
});

test('a rating outside 1 to 5 fails validation', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $staff = User::factory()->create();
    $copy = Copy::factory()->create();
    app(CreateBorrowingAction::class)->execute($member, $copy, $staff);

    Livewire::actingAs($member)
        ->test(Show::class, ['book' => $copy->book])
        ->set('rating', 6)
        ->call('submitReview')
        ->assertHasErrors(['rating']);
});

test('a member can delete their own review', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $review = Review::factory()->for($member)->create();

    Livewire::actingAs($member)
        ->test(Show::class, ['book' => $review->book])
        ->call('deleteReview', $review->id)
        ->assertDispatched('toast', type: 'success');

    $this->assertModelMissing($review);
});

test('a member cannot delete another members review', function () {
    $member = subscribedMember();
    $member->givePermissionTo('books.view');
    $otherMember = subscribedMember();
    $review = Review::factory()->for($otherMember)->create();

    Livewire::actingAs($member)
        ->test(Show::class, ['book' => $review->book])
        ->call('deleteReview', $review->id)
        ->assertForbidden();
});

test('staff with books.manage can moderate any review', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo('books.view', 'books.manage');
    $review = Review::factory()->create();

    Livewire::actingAs($staff)
        ->test(Show::class, ['book' => $review->book])
        ->call('deleteReview', $review->id)
        ->assertDispatched('toast', type: 'success');

    $this->assertModelMissing($review);
});

test('the book catalog shows the average rating and review count', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('books.view');
    $book = Book::factory()->create();
    Review::factory()->for($book)->create(['rating' => 4]);
    Review::factory()->for($book)->create(['rating' => 2]);

    $this->actingAs($user)->get(route('books.index'))->assertSee('3.0');
});
