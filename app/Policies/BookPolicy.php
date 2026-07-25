<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

final class BookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('books.view');
    }

    public function view(User $user, Book $book): bool
    {
        return $user->can('books.view');
    }

    public function create(User $user): bool
    {
        return $user->can('books.manage');
    }

    public function update(User $user, Book $book): bool
    {
        return $user->can('books.manage');
    }

    public function delete(User $user, Book $book): bool
    {
        return $user->can('books.manage');
    }
}
