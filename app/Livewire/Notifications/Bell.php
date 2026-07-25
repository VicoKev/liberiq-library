<?php

declare(strict_types=1);

namespace App\Livewire\Notifications;

use App\Notifications\BookImportCompletedNotification;
use App\Notifications\BorrowingConfirmedNotification;
use App\Notifications\BorrowingDueSoonNotification;
use App\Notifications\BorrowingOverdueNotification;
use App\Notifications\KycApprovedNotification;
use App\Notifications\KycRejectedNotification;
use App\Notifications\PenaltyAppliedNotification;
use App\Notifications\ReservationExpiredNotification;
use App\Notifications\ReservationReadyNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

final class Bell extends Component
{
    public function markAsRead(string $notificationId): void
    {
        Auth::user()->notifications()->whereKey($notificationId)->first()?->markAsRead();
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    public function getUnreadCountProperty(): int
    {
        return Auth::user()->unreadNotifications()->count();
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    public function getRecentNotificationsProperty(): Collection
    {
        return Auth::user()->notifications()->latest()->limit(8)->get();
    }

    public function message(DatabaseNotification $notification): string
    {
        $data = $notification->data;

        return match ($notification->type) {
            BookImportCompletedNotification::class => __(':count ouvrage(s) importé(s)', ['count' => $data['imported_count']]),
            BorrowingConfirmedNotification::class => __('Emprunt confirmé : :title', ['title' => $data['book_title']]),
            BorrowingDueSoonNotification::class => __('Échéance proche : :title', ['title' => $data['book_title']]),
            BorrowingOverdueNotification::class => __('Emprunt en retard : :title', ['title' => $data['book_title']]),
            KycApprovedNotification::class => __("Votre vérification d'identité est approuvée"),
            KycRejectedNotification::class => __("Vérification d'identité rejetée : :reason", ['reason' => $data['rejection_reason']]),
            PenaltyAppliedNotification::class => __('Pénalité appliquée : :amount :currency', [
                'amount' => number_format((float) $data['amount'], 0, ',', ' '),
                'currency' => config('circulation.penalty.currency'),
            ]),
            ReservationExpiredNotification::class => __('Réservation expirée : :title', ['title' => $data['book_title']]),
            ReservationReadyNotification::class => __('Réservation prête : :title', ['title' => $data['book_title']]),
            default => __('Notification'),
        };
    }

    public function render(): View
    {
        return view('livewire.notifications.bell');
    }
}
