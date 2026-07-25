<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\KycVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class KycApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly KycVerification $kycVerification) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__("Votre vérification d'identité est approuvée"))
            ->greeting(__('Bonjour :name', ['name' => $notifiable->first_name]))
            ->line(__("Votre dossier de vérification d'identité a été approuvé."))
            ->line(__('Vous pouvez désormais emprunter des ouvrages.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kyc_verification_id' => $this->kycVerification->id,
        ];
    }
}
