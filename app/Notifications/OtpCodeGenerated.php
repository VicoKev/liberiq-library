<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\OtpCode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

final class OtpCodeGenerated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly OtpCode $otpCode) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Votre code de vérification Liberiq Library'))
            ->greeting(__('Bonjour :name', ['name' => $notifiable->first_name]))
            ->line(__('Voici votre code de vérification :'))
            ->line(new HtmlString('<p style="font-size:24px;font-weight:600;letter-spacing:4px;">'.$this->otpCode->code.'</p>'))
            ->line(__('Ce code expire dans :minutes minutes.', ['minutes' => (string) now()->diffInMinutes($this->otpCode->expires_at)]))
            ->line(__("Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet e-mail."));
    }
}
