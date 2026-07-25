<?php

declare(strict_types=1);

namespace App\Livewire\Staff;

use App\Actions\Staff\AcceptStaffInvitationAction;
use App\Exceptions\Staff\InvitationInvalidException;
use App\Models\StaffInvitation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.guest')]
final class AcceptInvitation extends Component
{
    public StaffInvitation $invitation;

    public string $token = '';

    public string $firstName = '';

    public string $lastName = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $isValid = true;

    public function mount(StaffInvitation $staffInvitation): void
    {
        $this->invitation = $staffInvitation;
        $this->token = (string) request()->query('token', '');
        $this->isValid = $this->invitation->matchesToken($this->token) && $this->invitation->is_pending;
    }

    public function accept(AcceptStaffInvitationAction $acceptStaffInvitation): void
    {
        $this->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        try {
            $user = $acceptStaffInvitation->execute($this->invitation, $this->token, [
                'first_name' => $this->firstName,
                'last_name' => $this->lastName,
                'password' => $this->password,
            ]);
        } catch (InvitationInvalidException $exception) {
            $this->isValid = false;
            $this->addError('invitation', $exception->getMessage());

            return;
        }

        Auth::login($user);

        $this->redirectRoute('dashboard', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.staff.accept-invitation');
    }
}
