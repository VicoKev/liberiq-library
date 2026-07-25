<?php

declare(strict_types=1);

namespace App\Actions\Kyc;

use App\Enums\KycVerificationStatus;
use App\Events\KycStatusChanged;
use App\Exceptions\Kyc\KycReviewException;
use App\Models\KycVerification;
use App\Models\User;

final class ApproveKycAction
{
    public function execute(KycVerification $kycVerification, User $reviewer): KycVerification
    {
        if ($kycVerification->status !== KycVerificationStatus::PENDING) {
            throw new KycReviewException(__('Ce dossier a déjà été examiné.'));
        }

        $kycVerification->update([
            'status' => KycVerificationStatus::APPROVED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        KycStatusChanged::dispatch($kycVerification);

        return $kycVerification;
    }
}
