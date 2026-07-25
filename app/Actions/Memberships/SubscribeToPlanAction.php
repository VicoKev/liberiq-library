<?php

declare(strict_types=1);

namespace App\Actions\Memberships;

use App\Enums\SubscriptionStatus;
use App\Exceptions\Memberships\SubscriptionNotAllowedException;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\User;

final class SubscribeToPlanAction
{
    public function execute(User $user, MembershipPlan $plan): Subscription
    {
        if (! $plan->is_active) {
            throw new SubscriptionNotAllowedException(__("Cette formule n'est plus disponible."));
        }

        if ($user->activeSubscription()) {
            throw new SubscriptionNotAllowedException(__('Vous avez déjà un abonnement actif.'));
        }

        return Subscription::query()->create([
            'user_id' => $user->id,
            'membership_plan_id' => $plan->id,
            'starts_at' => now(),
            'ends_at' => now()->addDays($plan->duration_days),
            'status' => SubscriptionStatus::ACTIVE,
            'auto_renew' => false,
        ]);
    }
}
