<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WishlistItem;

final class WishlistItemPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, WishlistItem $wishlistItem): bool
    {
        return $user->id === $wishlistItem->user_id;
    }
}
