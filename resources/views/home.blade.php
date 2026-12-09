@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<header class="page-heading"><h1>Dashboard</h1><p>Selamat datang, {{ $user->name }}. Anda masuk sebagai {{ $user->role->label() }}.</p></header>

<section class="panel" aria-labelledby="stat-title">
    <h2 id="stat-title">Ringkasan</h2>
    <div class="total-grid">
        <div class="total-group"><h3>Santri aktif</h3><p>{{ $studentCount }} santri</p></div>
        <div class="total-group"><h3>Kegiatan aktif</h3><p>{{ $activityCount }} kegiatan</p></div>
        <div class="total-group"><h3>Sesi hari ini</h3><p>{{ $todaySessions }} sesi</p><span class="muted">{{ $todayRecords }} catatan</span></div>
        <div class="total-group"><h3>Catatan bulan ini</h3><p>{{ $monthRecords }} catatan</p></div>
    </div>
</section>

<div class="work-grid">
    @can('record-attendance')
        @foreach($activities as $activity)
            <a class="work-link" href="{{ route('presensi.index', ['activity_id' => $activity->id]) }}">
                <strong>Presensi {{ $activity->name }}</strong>
                <span>{{ $activity->group->label() }} · catat kehadiran santri.</span>
            </a>
        @endforeach
        <a class="work-link" href="{{ route('rekap.index') }}">
            <strong>{{ $user->role === App\Enums\UserRole::Akademik ? 'Rekap Akademik' : 'Rekap Pengasuhan' }}</strong>
            <span>Lihat rekapitulasi kehadiran bagian Anda.</span>
        </a>
    @endcan

    @can('manage-master')
        <a class="work-link" href="{{ route('santri.index') }}"><strong>Data Santri</strong><span>Kelola daftar santri.</span></a>
        <a class="work-link" href="{{ route('kegiatan.index') }}"><strong>Data Kegiatan</strong><span>Atur kegiatan presensi.</span></a>
        <a class="work-link" href="{{ route('pengguna.index') }}"><strong>Data Pengguna</strong><span>Kelola akun petugas dan hak akses.</span></a>
        <a class="work-link" href="{{ route('status.index') }}"><strong>Status Kehadiran</strong><span>Hadir, Izin, Sakit, dan Alpa.</span></a>
        <a class="work-link" href="{{ route('rekap.index') }}"><strong>Rekapitulasi Kehadiran</strong><span>Telusuri dan cetak laporan.</span></a>
    @endcan

    @if($user->role === App\Enums\UserRole::Wakur)
        <a class="work-link" href="{{ route('rekap.kegiatan') }}"><strong>Rekap Per Kegiatan</strong><span>Ringkasan kehadiran tiap kegiatan.</span></a>
        <a class="work-link" href="{{ route('rekap.students') }}"><strong>Rekap Per Santri</strong><span>Total kehadiran masing-masing santri.</span></a>
        <a class="work-link" href="{{ route('rekap.index') }}"><strong>Filter Periode</strong><span>Pilih rentang tanggal laporan.</span></a>
        <a class="work-link" href="{{ route('rekap.print') }}"><strong>Cetak Laporan</strong><span>Cetak atau simpan PDF.</span></a>
    @endif
</div>
@endsection
