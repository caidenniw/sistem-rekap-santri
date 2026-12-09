<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Akademik = 'akademik';
    case Pengasuhan = 'pengasuhan';
    case Wakur = 'wakur';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Akademik => 'Petugas akademik',
            self::Pengasuhan => 'Petugas pengasuhan',
            self::Wakur => 'Staf/Wakur',
        };
    }
}
