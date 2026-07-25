<?php

declare(strict_types=1);

namespace App\Actions\Books;

use App\Exceptions\Books\ReviewNotAllowedException;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;

final class CreateReviewAction
{
    public function execute(User $member, Book $book, int $rating, ?string $comment): Review
    {
        if (! $book->borrowings()->where('user_id', $member->id)->exists()) {
            throw new ReviewNotAllowedException(__('Vous devez avoir emprunté cet ouvrage pour pouvoir le noter.'));
        }

        if (Review::query()->where('book_id', $book->id)->where('user_id', $member->id)->exists()) {
            throw new ReviewNotAllowedException(__('Vous avez déjà noté cet ouvrage.'));
        }

        return Review::query()->create([
            'book_id' => $book->id,
            'user_id' => $member->id,
            'rating' => $rating,
            'comment' => $comment,
        ]);
    }
}
