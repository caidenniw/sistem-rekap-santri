<?php

namespace App\Enums;

enum ActivityCategory: string
{
    case Akademik = 'akademik';
    case Pengasuhan = 'pengasuhan';

    public function label(): string
    {
        return match ($this) {
            self::Akademik => 'Akademik',
            self::Pengasuhan => 'Pengasuhan/Asrama',
        };
    }

    public function recorder(): string
    {
        return match ($this) {
            self::Akademik => 'Petugas akademik',
            self::Pengasuhan => 'Petugas pengasuhan',
        };
    }

    public static function forRole(UserRole $role): ?self
    {
        return match ($role) {
            UserRole::Akademik => self::Akademik,
            UserRole::Pengasuhan => self::Pengasuhan,
            default => null,
        };
    }
}
