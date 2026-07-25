<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Enums\UserStatus;
use App\Exceptions\Staff\InvitationInvalidException;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final class AcceptStaffInvitationAction
{
    /**
     * @param  array{first_name: string, last_name: string, password: string}  $data
     */
    public function execute(StaffInvitation $invitation, string $token, array $data): User
    {
        if (! $invitation->matchesToken($token) || ! $invitation->is_pending) {
            throw new InvitationInvalidException(__('Cette invitation est invalide ou a expiré.'));
        }

        $user = User::query()->create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $invitation->email,
            'password' => Hash::make($data['password']),
            'status' => UserStatus::ACTIVE,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        $user->assignRole($invitation->role);

        $invitation->update(['accepted_at' => now()]);

        return $user;
    }
}
