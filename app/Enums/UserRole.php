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

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Mengelola data santri, kegiatan, status, dan akun petugas. Melihat semua rekap. Tidak mengisi presensi.',
            self::Akademik => 'Mengisi presensi kegiatan akademik (mis. PBM, Salat Zuhur, Salat Asar). Melihat rekap akademik saja.',
            self::Pengasuhan => 'Mengisi presensi kegiatan pengasuhan/asrama (mis. Tahfiz, Salat Subuh, Magrib, Isya). Melihat rekap pengasuhan saja.',
            self::Wakur => 'Melihat dan mencetak semua rekap. Tidak mengisi presensi dan tidak mengubah data.',
        };
    }
}
