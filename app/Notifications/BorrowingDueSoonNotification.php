<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class BorrowingDueSoonNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Borrowing $borrowing) {}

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
            ->subject(__('Échéance proche pour votre emprunt'))
            ->greeting(__('Bonjour :name', ['name' => $notifiable->first_name]))
            ->line(__('Votre emprunt de « :title » arrive à échéance le :date.', [
                'title' => $this->borrowing->copy->book->title,
                'date' => $this->borrowing->due_at->format('d/m/Y'),
            ]))
            ->line(__('Pensez à le retourner ou à le prolonger depuis votre espace membre si besoin.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'borrowing_id' => $this->borrowing->id,
            'book_title' => $this->borrowing->copy->book->title,
            'due_at' => $this->borrowing->due_at->toIso8601String(),
        ];
    }
}
