<?php

declare(strict_types=1);

namespace App\Actions\Kyc;

use App\Enums\KycVerificationStatus;
use App\Events\KycStatusChanged;
use App\Exceptions\Kyc\KycReviewException;
use App\Models\KycVerification;
use App\Models\User;

final class RejectKycAction
{
    public function execute(KycVerification $kycVerification, User $reviewer, string $reason): KycVerification
    {
        if ($kycVerification->status !== KycVerificationStatus::PENDING) {
            throw new KycReviewException(__('Ce dossier a déjà été examiné.'));
        }

        $kycVerification->update([
            'status' => KycVerificationStatus::REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        KycStatusChanged::dispatch($kycVerification);

        return $kycVerification;
    }
}
