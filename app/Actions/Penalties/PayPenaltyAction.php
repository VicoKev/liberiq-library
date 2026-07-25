<?php

declare(strict_types=1);

namespace App\Actions\Penalties;

use App\Enums\PenaltyStatus;
use App\Exceptions\Penalties\PenaltyAlreadyProcessedException;
use App\Models\Penalty;

final class PayPenaltyAction
{
    public function execute(Penalty $penalty): Penalty
    {
        if ($penalty->status !== PenaltyStatus::PENDING) {
            throw new PenaltyAlreadyProcessedException(__('Cette pénalité a déjà été traitée.'));
        }

        $penalty->update([
            'status' => PenaltyStatus::PAID,
            'paid_at' => now(),
        ]);

        return $penalty;
    }
}
