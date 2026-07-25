<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app', ['title' => 'Mon profil', 'header' => 'Mon profil'])]
final class Edit extends Component
{
    use WithFileUploads;

    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $phone = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public $avatar = null;

    public function mount(): void
    {
        $user = Auth::user();

        $this->firstName = $user->first_name;
        $this->lastName = $user->last_name;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
    }

    public function updateProfile(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update([
            'first_name' => $validated['firstName'],
            'last_name' => $validated['lastName'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
        ]);

        $this->dispatch('toast', message: __('Profil mis à jour.'), type: 'success');
    }

    public function updatePassword(): void
    {
        $user = Auth::user();

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if (! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', __('Mot de passe actuel incorrect.'));

            return;
        }

        $user->update(['password' => Hash::make($this->password)]);

        $this->reset(['currentPassword', 'password', 'password_confirmation']);

        $this->dispatch('toast', message: __('Mot de passe mis à jour.'), type: 'success');
    }

    public function uploadAvatar(): void
    {
        $this->validate([
            'avatar' => ['required', 'image', 'max:2048'],
        ]);

        Auth::user()->addMedia($this->avatar->getRealPath())
            ->usingFileName($this->avatar->getClientOriginalName())
            ->toMediaCollection('avatar');

        $this->reset('avatar');

        $this->dispatch('toast', message: __('Photo de profil mise à jour.'), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.profile.edit');
    }
}
