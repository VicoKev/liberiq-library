<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('staff.view');
    }

    public function create(User $user): bool
    {
        return $user->can('staff.manage');
    }

    public function view(User $user, User $model): bool
    {
        return $user->id === $model->id || $user->can('staff.view');
    }

    public function update(User $user, User $model): bool
    {
        return $user->id === $model->id || $user->can('staff.manage');
    }

    public function manageRoles(User $user, User $model): bool
    {
        return $user->can('staff.manage');
    }
}
