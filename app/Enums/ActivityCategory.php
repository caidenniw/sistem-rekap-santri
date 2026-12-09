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

    public static function forRole(UserRole $role): ?self
    {
        return match ($role) {
            UserRole::Akademik => self::Akademik,
            UserRole::Pengasuhan => self::Pengasuhan,
            default => null,
        };
    }
}
