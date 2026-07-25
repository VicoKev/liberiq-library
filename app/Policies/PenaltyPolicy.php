<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Penalty;
use App\Models\User;

final class PenaltyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('penalties.manage');
    }

    public function view(User $user, Penalty $penalty): bool
    {
        return $user->id === $penalty->user_id || $user->can('penalties.manage');
    }

    public function pay(User $user, Penalty $penalty): bool
    {
        return $user->can('penalties.manage');
    }

    public function waive(User $user, Penalty $penalty): bool
    {
        return $user->can('penalties.manage');
    }
}
