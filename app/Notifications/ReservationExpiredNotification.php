<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ReservationExpiredNotification extends Notification implements ShouldQueue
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
            ->subject(__('Votre réservation a expiré'))
            ->greeting(__('Bonjour :name', ['name' => $notifiable->first_name]))
            ->line(__('Votre réservation pour « :title » a expiré faute de retrait dans le délai imparti.', [
                'title' => $this->reservation->book->title,
            ]))
            ->line(__('Vous pouvez réserver à nouveau cet ouvrage si vous le souhaitez.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'reservation_id' => $this->reservation->id,
            'book_title' => $this->reservation->book->title,
        ];
    }
}
