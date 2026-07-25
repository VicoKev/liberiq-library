<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\KycVerification;
use App\Models\User;

final class KycVerificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('kyc.review');
    }

    public function view(User $user, KycVerification $kycVerification): bool
    {
        return $user->id === $kycVerification->user_id || $user->can('kyc.review');
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function review(User $user, KycVerification $kycVerification): bool
    {
        return $user->can('kyc.review');
    }
}
