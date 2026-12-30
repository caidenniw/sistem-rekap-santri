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
            self::Admin => 'Mengelola data santri, kegiatan, status kehadiran, dan akun petugas. Dapat melihat semua rekap, tetapi tidak mengisi presensi.',
            self::Akademik => 'Mengisi presensi pelajaran per kelas dan jam pelajaran untuk kelas yang ditugaskan, presensi Salat Zuhur/Asar, dan melihat rekap akademik.',
            self::Pengasuhan => 'Mengisi presensi kegiatan pengasuhan (mis. Tahfiz, Salat Subuh, Salat Magrib, Salat Isya) dan melihat rekap kehadiran bagian pengasuhan.',
            self::Wakur => 'Melihat, memfilter, dan mencetak semua rekap kehadiran. Tidak mengisi presensi dan tidak mengubah data.',
        };
    }

    public function homeMessage(): string
    {
        return match ($this) {
            self::Admin => 'Anda dapat mengelola data santri, kegiatan, status kehadiran, dan akun petugas, serta melihat semua rekap kehadiran.',
            self::Akademik => 'Anda dapat mengisi presensi pelajaran kelas yang ditugaskan kepada Anda dari menu Jadwal Hari Ini.',
            self::Pengasuhan => 'Anda dapat mengisi presensi kegiatan pengasuhan dan melihat rekap kehadiran bagian pengasuhan.',
            self::Wakur => 'Anda dapat melihat, memfilter, dan mencetak semua rekap kehadiran.',
        };
    }
}
