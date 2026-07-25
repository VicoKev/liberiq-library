<?php

declare(strict_types=1);

namespace App\Actions\Penalties;

use App\Enums\PenaltyStatus;
use App\Exceptions\Penalties\PenaltyAlreadyProcessedException;
use App\Models\Penalty;
use App\Models\User;

final class WaivePenaltyAction
{
    public function execute(Penalty $penalty, User $staff, string $reason): Penalty
    {
        if ($penalty->status !== PenaltyStatus::PENDING) {
            throw new PenaltyAlreadyProcessedException(__('Cette pénalité a déjà été traitée.'));
        }

        $penalty->update([
            'status' => PenaltyStatus::WAIVED,
            'waived_by' => $staff->id,
            'waived_reason' => $reason,
            'waived_at' => now(),
        ]);

        return $penalty;
    }
}
