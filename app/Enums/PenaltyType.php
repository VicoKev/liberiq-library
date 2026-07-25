<?php

declare(strict_types=1);

namespace App\Enums;

enum PenaltyType: string
{
    case LATE_RETURN = 'late_return';
    case LOST_COPY = 'lost_copy';
    case DAMAGED_COPY = 'damaged_copy';

    public function label(): string
    {
        return match ($this) {
            self::LATE_RETURN => 'Retard de retour',
            self::LOST_COPY => 'Exemplaire perdu',
            self::DAMAGED_COPY => 'Exemplaire endommagé',
        };
    }
}
