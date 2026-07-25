<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class BookImportCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string>  $errors
     */
    public function __construct(
        private readonly int $importedCount,
        private readonly array $errors,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('Import du catalogue terminé'))
            ->greeting(__('Bonjour :name', ['name' => $notifiable->first_name]))
            ->line(__(':count ouvrage(s) importé(s) avec succès.', ['count' => (string) $this->importedCount]));

        if ($this->errors !== []) {
            $message->line(__(':count ligne(s) en erreur :', ['count' => (string) count($this->errors)]));

            foreach (array_slice($this->errors, 0, 10) as $error) {
                $message->line('- '.$error);
            }
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'imported_count' => $this->importedCount,
            'error_count' => count($this->errors),
            'errors' => array_slice($this->errors, 0, 10),
        ];
    }
}
