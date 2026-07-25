<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\OtpCodeGenerated;

final class GenerateOtpCodeAction
{
    public function execute(User $user, string $type = 'email_verification'): OtpCode
    {
        $user->otpCodes()
            ->forType($type)
            ->valid()
            ->update(['is_used' => true]);

        $otpCode = $user->otpCodes()->create([
            'code' => mb_str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'type' => $type,
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
            'is_used' => false,
        ]);

        $user->notify(new OtpCodeGenerated($otpCode));

        return $otpCode;
    }
}
