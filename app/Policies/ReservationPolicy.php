<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

final class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('borrowings.manage');
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user->id === $reservation->user_id || $user->can('borrowings.manage');
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->id === $reservation->user_id || $user->can('borrowings.manage');
    }

    public function fulfill(User $user, Reservation $reservation): bool
    {
        return $user->can('borrowings.manage');
    }
}
