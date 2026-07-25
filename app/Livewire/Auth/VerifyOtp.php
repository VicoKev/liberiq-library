<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Actions\Auth\GenerateOtpCodeAction;
use App\Actions\Auth\VerifyOtpCodeAction;
use App\Enums\UserStatus;
use App\Exceptions\Auth\OtpVerificationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.guest')]
final class VerifyOtp extends Component
{
    private const int RESEND_COOLDOWN_SECONDS = 60;

    public string $code = '';

    public int $resendCooldownSeconds = 0;

    public function mount(): void
    {
        if (Auth::user()->status === UserStatus::ACTIVE) {
            $this->redirectRoute('dashboard', navigate: true);
        }

        $throttleKey = 'otp-resend|'.Auth::id();

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $this->resendCooldownSeconds = RateLimiter::availableIn($throttleKey);
        }
    }

    public function verify(VerifyOtpCodeAction $verifyOtpCode): void
    {
        $this->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        try {
            $verifyOtpCode->execute(Auth::user(), $this->code);
        } catch (OtpVerificationException $exception) {
            $this->addError('code', $exception->getMessage());

            return;
        }

        $this->redirectRoute('dashboard', navigate: true);
    }

    public function resend(GenerateOtpCodeAction $generateOtpCode): void
    {
        $throttleKey = 'otp-resend|'.Auth::id();

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->resendCooldownSeconds = $seconds;
            $this->dispatch('toast', message: __('Veuillez patienter :seconds secondes avant de redemander un code.', ['seconds' => (string) $seconds]), type: 'warning');

            return;
        }

        RateLimiter::hit($throttleKey, self::RESEND_COOLDOWN_SECONDS);

        $generateOtpCode->execute(Auth::user());

        $this->resendCooldownSeconds = self::RESEND_COOLDOWN_SECONDS;
        $this->dispatch('otp-resent');
        $this->dispatch('toast', message: __('Un nouveau code vous a été envoyé par e-mail.'), type: 'success');
    }

    public function render()
    {
        return view('livewire.auth.verify-otp');
    }
}
