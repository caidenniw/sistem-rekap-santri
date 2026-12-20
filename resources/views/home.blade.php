@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<header class="page-heading"><h1>Beranda</h1><p>Selamat datang, {{ $user->name }}. Anda masuk sebagai {{ $user->role->label() }}: {{ lcfirst($user->role->description()) }}</p></header>

@php($pending = collect($setup)->where('done', false))
@if($pending->isNotEmpty())
    <section class="panel setup" aria-labelledby="setup-title">
        <h2 id="setup-title">Langkah persiapan</h2>
        <p class="muted">Selesaikan berurutan agar petugas bisa mulai mengisi presensi. {{ count($setup) - $pending->count() }} dari {{ count($setup) }} selesai.</p>
        <ol class="steps">
            @foreach($setup as $step)
                <li @class(['done' => $step['done']])>
                    <span class="step-state">{{ $step['done'] ? 'Selesai' : 'Belum' }}</span>
                    @if($step['done']) <span>{{ $step['label'] }}</span> @else <a href="{{ route($step['route']) }}">{{ $step['label'] }}</a> @endif
                </li>
            @endforeach
        </ol>
    </section>
@endif

@can('record-attendance')
    <section class="panel" aria-labelledby="today-title">
        <div class="section-row">
            <h2 id="today-title">Presensi hari ini</h2>
            <span class="muted">{{ today()->translatedFormat('l, d F Y') }} · {{ $studentCount }} santri aktif</span>
        </div>
        @if($activities->isEmpty())
            <p class="muted">Belum ada kegiatan untuk bagian Anda. Minta admin menambahkannya di Data Kegiatan.</p>
        @else
            <ul class="today-list" role="list">
                @foreach($activities as $activity)
                    @php($done = (int) ($todayByActivity[$activity->id] ?? 0))
                    <li>
                        <div>
                            <strong>{{ $activity->name }}</strong>
                            @if($activity->group->label() !== $activity->name)<span class="muted">{{ $activity->group->label() }}</span>@endif
                        </div>
                        <span @class(['badge', 'neutral' => $done === 0, 'warn' => $done > 0 && $done < $studentCount])>
                            {{ $done === 0 ? 'Belum diisi' : ($done >= $studentCount ? 'Lengkap' : "$done dari $studentCount santri") }}
                        </span>
                        <a class="button {{ $done === 0 ? 'primary' : 'secondary' }}" href="{{ route('presensi.show', ['activity' => $activity->id, 'date' => today()->toDateString()]) }}">
                            {{ $done === 0 ? 'Isi presensi' : 'Buka' }}<span class="visually-hidden"> {{ $activity->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="muted small-note">Untuk tanggal lain, pilih kegiatan dari menu Presensi.</p>
        @endif
    </section>
@endcan

<section class="panel" aria-labelledby="stat-title">
    <h2 id="stat-title">Ringkasan{{ $user->can('record-attendance') ? ' bagian Anda' : '' }}</h2>
    <dl class="stats">
        <div><dt>Santri aktif</dt><dd>{{ $studentCount }}</dd></div>
        <div><dt>Kegiatan aktif</dt><dd>{{ $activityCount }}</dd></div>
        <div><dt>Sesi presensi hari ini</dt><dd>{{ $todaySessions }}</dd></div>
        <div><dt>Catatan kehadiran bulan ini</dt><dd>{{ $monthRecords }}</dd></div>
    </dl>
</section>

<div class="work-grid">
    @can('record-attendance')
        <a class="work-link" href="{{ route('rekap.index') }}">
            <strong>{{ $user->role === App\Enums\UserRole::Akademik ? 'Rekap Akademik' : 'Rekap Pengasuhan' }}</strong>
            <span>Lihat rekapitulasi kehadiran bagian Anda.</span>
        </a>
    @endcan

    @can('manage-master')
        <a class="work-link" href="{{ route('santri.index') }}"><strong>Data Santri</strong><span>Tambah, ubah, atau arsipkan santri.</span></a>
        <a class="work-link" href="{{ route('kegiatan.index') }}"><strong>Data Kegiatan</strong><span>Atur kegiatan dan bagian yang mencatatnya.</span></a>
        <a class="work-link" href="{{ route('pengguna.index') }}"><strong>Data Pengguna</strong><span>Buat akun petugas dan atur perannya.</span></a>
        <a class="work-link" href="{{ route('status.index') }}"><strong>Status Kehadiran</strong><span>Pilihan status: Hadir, Izin, Sakit, Alpa.</span></a>
        <a class="work-link" href="{{ route('rekap.kegiatan') }}"><strong>Rekapitulasi Kehadiran</strong><span>Rekap per kegiatan, per santri, dan cetak laporan.</span></a>
    @endcan

    @if($user->role === App\Enums\UserRole::Wakur)
        <a class="work-link" href="{{ route('rekap.kegiatan') }}"><strong>Rekap Per Kegiatan</strong><span>Ringkasan kehadiran tiap kegiatan.</span></a>
        <a class="work-link" href="{{ route('rekap.students') }}"><strong>Rekap Per Santri</strong><span>Total kehadiran masing-masing santri.</span></a>
        <a class="work-link" href="{{ route('rekap.index') }}"><strong>Filter Periode</strong><span>Pilih rentang tanggal laporan.</span></a>
        <a class="work-link" href="{{ route('rekap.print') }}"><strong>Cetak Laporan</strong><span>Cetak atau simpan PDF.</span></a>
    @endif
</div>
@endsection
