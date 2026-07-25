<?php

declare(strict_types=1);

namespace App\Actions\Kyc;

use App\Enums\KycVerificationStatus;
use App\Exceptions\Kyc\KycSubmissionException;
use App\Models\KycVerification;
use App\Models\User;
use Illuminate\Http\UploadedFile;

final class SubmitKycVerificationAction
{
    public function execute(User $user, UploadedFile $idFront, UploadedFile $idBack, UploadedFile $selfie): KycVerification
    {
        $existing = $user->kycVerification;

        if ($existing?->status === KycVerificationStatus::APPROVED) {
            throw new KycSubmissionException(__("Votre vérification d'identité est déjà approuvée."));
        }

        if ($existing?->status === KycVerificationStatus::PENDING) {
            throw new KycSubmissionException(__('Votre dossier est déjà en cours d\'examen.'));
        }

        $kycVerification = $existing ?? new KycVerification(['user_id' => $user->id]);

        $kycVerification->fill([
            'status' => KycVerificationStatus::PENDING,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();

        // Each collection is singleFile(), so adding new media automatically
        // replaces whatever was submitted on a previous, rejected attempt.
        $kycVerification->addMedia($idFront->getRealPath())->usingFileName($idFront->getClientOriginalName())->toMediaCollection('id_front');
        $kycVerification->addMedia($idBack->getRealPath())->usingFileName($idBack->getClientOriginalName())->toMediaCollection('id_back');
        $kycVerification->addMedia($selfie->getRealPath())->usingFileName($selfie->getClientOriginalName())->toMediaCollection('selfie');

        return $kycVerification;
    }
}
