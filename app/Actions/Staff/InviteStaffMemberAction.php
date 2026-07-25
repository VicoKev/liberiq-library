<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Models\StaffInvitation;
use App\Models\User;
use App\Notifications\StaffInvitationNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

final class InviteStaffMemberAction
{
    private const int EXPIRY_DAYS = 7;

    public function execute(string $email, string $role, User $invitedBy): StaffInvitation
    {
        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => __('Un compte existe déjà avec cet e-mail.'),
            ]);
        }

        if (StaffInvitation::query()->where('email', $email)->pending()->exists()) {
            throw ValidationException::withMessages([
                'email' => __('Une invitation est déjà en attente pour cet e-mail.'),
            ]);
        }

        $token = StaffInvitation::generateToken();

        $invitation = StaffInvitation::query()->create([
            'email' => $email,
            'role' => $role,
            'invited_by' => $invitedBy->id,
            'token' => StaffInvitation::hashToken($token),
            'expires_at' => now()->addDays(self::EXPIRY_DAYS),
        ]);

        Notification::route('mail', $email)
            ->notify(new StaffInvitationNotification($invitation, $token, $invitedBy));

        return $invitation;
    }
}
