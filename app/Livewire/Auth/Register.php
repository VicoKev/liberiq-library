<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Actions\Auth\RegisterUserAction;
use App\Models\Branch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.guest')]
final class Register extends Component
{
    private const int MAX_ATTEMPTS = 5;

    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $homeBranchId = null;

    public function register(RegisterUserAction $registerUser): void
    {
        $throttleKey = 'register|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('Trop de tentatives. Réessayez dans :seconds secondes.', ['seconds' => (string) $seconds]),
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $validated = $this->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'homeBranchId' => ['nullable', 'uuid', 'exists:branches,id'],
        ]);

        $user = $registerUser->execute([
            'first_name' => $validated['firstName'],
            'last_name' => $validated['lastName'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'password' => $validated['password'],
            'home_branch_id' => $validated['homeBranchId'] ?: null,
        ]);

        Auth::login($user);

        $this->redirectRoute('verify-otp', navigate: true);
    }

    /**
     * @return Collection<int, Branch>
     */
    public function getBranchesProperty(): Collection
    {
        return Branch::query()->active()->orderBy('name')->get();
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
