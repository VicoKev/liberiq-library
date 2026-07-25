<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ReservationReadyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Reservation $reservation) {}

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
            ->subject(__('Votre réservation est prête'))
            ->greeting(__('Bonjour :name', ['name' => $notifiable->first_name]))
            ->line(__('L\'ouvrage « :title » que vous avez réservé est disponible à :branch.', [
                'title' => $this->reservation->book->title,
                'branch' => $this->reservation->branch->name,
            ]))
            ->line(__('Merci de venir le retirer avant le :date.', ['date' => $this->reservation->expires_at?->format('d/m/Y')]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'reservation_id' => $this->reservation->id,
            'book_title' => $this->reservation->book->title,
            'branch_name' => $this->reservation->branch->name,
            'expires_at' => $this->reservation->expires_at?->toIso8601String(),
        ];
    }
}
