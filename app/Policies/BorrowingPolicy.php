<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Borrowing;
use App\Models\User;

final class BorrowingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('borrowings.manage');
    }

    public function view(User $user, Borrowing $borrowing): bool
    {
        return $user->id === $borrowing->user_id || $user->can('borrowings.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('borrowings.manage');
    }

    public function return(User $user, Borrowing $borrowing): bool
    {
        return $user->can('borrowings.manage');
    }

    public function extend(User $user, Borrowing $borrowing): bool
    {
        return $user->id === $borrowing->user_id || $user->can('borrowings.manage');
    }
}
