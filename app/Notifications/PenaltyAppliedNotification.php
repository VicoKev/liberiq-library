<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Penalty;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PenaltyAppliedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Penalty $penalty) {}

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
            ->subject(__('Une pénalité a été appliquée à votre compte'))
            ->greeting(__('Bonjour :name', ['name' => $notifiable->first_name]))
            ->line(__('Une pénalité de :amount :currency (:type) a été appliquée à votre compte.', [
                'amount' => number_format((float) $this->penalty->amount, 0, ',', ' '),
                'currency' => config('circulation.penalty.currency'),
                'type' => $this->penalty->type->label(),
            ]))
            ->line(__('Merci de la régulariser auprès du personnel de la bibliothèque.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'penalty_id' => $this->penalty->id,
            'amount' => (string) $this->penalty->amount,
            'type' => $this->penalty->type->value,
        ];
    }
}
