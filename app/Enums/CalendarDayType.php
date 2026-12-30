<?php

namespace App\Enums;

enum CalendarDayType: string
{
    case Normal = 'normal';
    case Holiday = 'holiday';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Holiday => 'Libur',
            self::Custom => 'Jadwal khusus',
        };
    }
}
