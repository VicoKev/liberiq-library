<?php

declare(strict_types=1);

namespace App\Enums;

enum ReservationStatus: string
{
    case PENDING = 'pending';
    case READY = 'ready';
    case FULFILLED = 'fulfilled';
    case EXPIRED = 'expired';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::READY => 'Prête au retrait',
            self::FULFILLED => 'Retirée',
            self::EXPIRED => 'Expirée',
            self::CANCELLED => 'Annulée',
        };
    }
}
