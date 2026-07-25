<?php

declare(strict_types=1);

namespace App\Enums;

enum CopyStatus: string
{
    case AVAILABLE = 'available';
    case BORROWED = 'borrowed';
    case RESERVED = 'reserved';
    case IN_REPAIR = 'in_repair';
    case LOST = 'lost';
    case WITHDRAWN = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Disponible',
            self::BORROWED => 'Emprunté',
            self::RESERVED => 'Réservé',
            self::IN_REPAIR => 'En réparation',
            self::LOST => 'Perdu',
            self::WITHDRAWN => 'Retiré',
        };
    }
}
