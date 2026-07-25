<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Copy;
use App\Models\User;

final class CopyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('books.view');
    }

    public function view(User $user, Copy $copy): bool
    {
        return $user->can('books.view');
    }

    public function create(User $user): bool
    {
        return $user->can('copies.manage');
    }

    public function update(User $user, Copy $copy): bool
    {
        return $user->can('copies.manage');
    }

    public function transfer(User $user, Copy $copy): bool
    {
        return $user->can('copies.manage');
    }

    public function delete(User $user, Copy $copy): bool
    {
        return $user->can('copies.manage');
    }
}
