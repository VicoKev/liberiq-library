<?php

declare(strict_types=1);

use App\Actions\Auth\GenerateOtpCodeAction;
use App\Models\User;
use App\Notifications\OtpCodeGenerated;

test('outgoing mail uses the Liberiq Library brand color and never mentions Laravel', function () {
    $user = User::factory()->create();
    $otpCode = app(GenerateOtpCodeAction::class)->execute($user);

    $rendered = (string) (new OtpCodeGenerated($otpCode))->toMail($user)->render();

    expect($rendered)
        ->toContain('#4f46e5')
        ->not->toContain('Laravel')
        ->toContain('Liberiq Library');
});
