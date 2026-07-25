<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

final class ReviewPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->id === $review->user_id || $user->can('books.manage');
    }
}
