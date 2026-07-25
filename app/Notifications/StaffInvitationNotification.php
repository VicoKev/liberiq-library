<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class StaffInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly StaffInvitation $invitation,
        private readonly string $token,
        private readonly User $invitedBy,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('staff-invitations.accept', [
            'staffInvitation' => $this->invitation->id,
            'token' => $this->token,
        ]);

        return (new MailMessage)
            ->subject(__('Invitation à rejoindre :app', ['app' => config('app.name')]))
            ->greeting(__('Bonjour,'))
            ->line(__(':name vous invite à rejoindre :app en tant que :role.', [
                'name' => $this->invitedBy->full_name,
                'app' => config('app.name'),
                'role' => $this->invitation->role,
            ]))
            ->action(__("Accepter l'invitation"), $url)
            ->line(__('Ce lien expire dans :days jours.', ['days' => (string) now()->diffInDays($this->invitation->expires_at)]))
            ->line(__('Si vous ne vous attendiez pas à cette invitation, vous pouvez ignorer cet e-mail.'));
    }
}
