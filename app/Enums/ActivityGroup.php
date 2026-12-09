<?php

namespace App\Enums;

enum ActivityGroup: string
{
    case Pbm = 'pbm';
    case Tahfiz = 'tahfiz';
    case Salat = 'salat';

    public function label(): string
    {
        return match ($this) {
            self::Pbm => 'PBM',
            self::Tahfiz => 'Tahfiz',
            self::Salat => 'Salat wajib',
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::Pbm => 1,
            self::Tahfiz => 2,
            self::Salat => 3,
        };
    }
}
