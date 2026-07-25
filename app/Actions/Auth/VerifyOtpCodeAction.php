<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Exceptions\Auth\OtpVerificationException;
use App\Models\User;

final class VerifyOtpCodeAction
{
    private const int MAX_ATTEMPTS = 5;

    public function execute(User $user, string $code, string $type = 'email_verification'): User
    {
        $otpCode = $user->otpCodes()
            ->forType($type)
            ->where('is_used', false)
            ->latest()
            ->first();

        if (! $otpCode) {
            throw new OtpVerificationException(__('Aucun code actif. Demandez-en un nouveau.'));
        }

        if ($otpCode->is_expired) {
            throw new OtpVerificationException(__('Ce code a expiré. Demandez-en un nouveau.'));
        }

        if ($otpCode->attempts >= self::MAX_ATTEMPTS) {
            $otpCode->update(['is_used' => true]);

            throw new OtpVerificationException(__('Trop de tentatives. Demandez un nouveau code.'));
        }

        if (! hash_equals($otpCode->code, $code)) {
            $otpCode->increment('attempts');

            $remaining = self::MAX_ATTEMPTS - $otpCode->attempts;

            throw new OtpVerificationException(__('Code invalide. :count tentative(s) restante(s).', ['count' => (string) max(0, $remaining)]));
        }

        $otpCode->update(['is_used' => true]);

        $user->markEmailAsVerified();
        $user->update(['status' => UserStatus::ACTIVE]);

        return $user->fresh();
    }
}
