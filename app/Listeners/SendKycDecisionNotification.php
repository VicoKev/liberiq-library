<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\KycVerificationStatus;
use App\Events\KycStatusChanged;
use App\Notifications\KycApprovedNotification;
use App\Notifications\KycRejectedNotification;

final class SendKycDecisionNotification
{
    public function handle(KycStatusChanged $event): void
    {
        $kycVerification = $event->kycVerification;

        match ($kycVerification->status) {
            KycVerificationStatus::APPROVED => $kycVerification->user->notify(new KycApprovedNotification($kycVerification)),
            KycVerificationStatus::REJECTED => $kycVerification->user->notify(new KycRejectedNotification($kycVerification)),
            default => null,
        };
    }
}
