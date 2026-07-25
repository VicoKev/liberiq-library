<?php

declare(strict_types=1);

namespace App\Enums;

enum PenaltyStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case WAIVED = 'waived';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::PAID => 'Payée',
            self::WAIVED => 'Remise',
        };
    }
}
