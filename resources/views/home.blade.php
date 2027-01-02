@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<header class="page-heading"><h1>Beranda</h1><p>Selamat datang, {{ $user->name }}. {{ $user->role->homeMessage() }}</p></header>

@php($pending = collect($setup)->where('done', false))
@if(count($setup) > 0)
    <section class="panel setup" aria-labelledby="setup-title">
        <h2 id="setup-title">Persiapan sistem</h2>
        @if($pending->isEmpty())
            <p class="muted">Semua langkah persiapan selesai. Petugas sudah bisa mulai mengisi presensi.</p>
            <details>
                <summary>Lihat rincian persiapan</summary>
                <ol class="steps">
                    @foreach($setup as $step)
                        <li class="done">
                            <span class="step-state">Selesai</span>
                            <span>{{ $step['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </details>
        @else
            <p class="muted">Selesaikan langkah berikut agar petugas bisa mulai mengisi presensi. {{ count($setup) - $pending->count() }} dari {{ count($setup) }} selesai.</p>
            <ol class="steps">
                @foreach($setup as $step)
                    <li @class(['done' => $step['done']])>
                        <span class="step-state">{{ $step['done'] ? 'Selesai' : 'Belum' }}</span>
                        @if($step['done']) <span>{{ $step['label'] }}</span> @else <a href="{{ route($step['route']) }}">{{ $step['label'] }}</a> @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
@endif

@can('record-academic')
    <section class="panel" aria-labelledby="lesson-title">
        <div class="section-row">
            <h2 id="lesson-title">{{ $user->can('view-own-schedule') ? 'Mengajar hari ini' : 'Presensi pelajaran hari ini' }}</h2>
            <span class="muted">{{ today()->translatedFormat('l, d F Y') }}</span>
        </div>
        @if($blocks->isEmpty())
            <p class="muted">Tidak ada jam pelajaran untuk Anda hari ini.</p>
        @else
            @include('academic.attendance.blocks', ['showTeacher' => ! $user->can('view-own-schedule')])
        @endif
        <div class="actions panel-actions">
            <a class="button secondary" href="{{ route('presensi-akademik.index') }}">Buka tanggal lain</a>
            @can('view-own-schedule')<a class="button secondary" href="{{ route('jadwal-mengajar') }}">Jadwal mengajar mingguan</a>@endcan
        </div>
    </section>
@endcan

@can('record-attendance')
    <section class="panel" aria-labelledby="today-title">
        <div class="section-row">
            <h2 id="today-title">Presensi hari ini</h2>
            <span class="muted">{{ today()->translatedFormat('l, d F Y') }} — {{ $studentCount }} santri aktif</span>
        </div>
        @if($activities->isEmpty())
            <p class="muted">Belum ada kegiatan aktif untuk bagian Anda. Hubungi admin untuk menambahkannya di Data Kegiatan.</p>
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
                            {{ $done === 0 ? 'Isi presensi' : ($done >= $studentCount ? 'Lihat' : 'Lanjutkan') }}<span class="visually-hidden"> {{ $activity->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="actions panel-actions">
                <a class="button secondary" href="{{ route('presensi.index') }}">Isi presensi tanggal lain</a>
            </div>
        @endif
    </section>
@endcan

@can('view-reports')
<section class="panel" aria-labelledby="stat-title">
    <h2 id="stat-title">Ringkasan{{ $user->can('record-attendance') ? ' bagian Anda' : '' }}</h2>
    <dl class="stats">
        <div><dt>Santri aktif</dt><dd>{{ $studentCount }}</dd></div>
        <div><dt>Kegiatan aktif</dt><dd>{{ $activityCount }}</dd></div>
        <div><dt>Kegiatan terisi hari ini</dt><dd>{{ $todaySessions }}</dd></div>
        <div><dt>Data kehadiran bulan ini</dt><dd>{{ $monthRecords }}</dd></div>
    </dl>
</section>
@endcan

<div class="work-grid">
    @can('record-attendance')
        <a class="work-link" href="{{ route('rekap.index') }}">
            <strong>Rekap Kehadiran</strong>
            <span>Lihat data kehadiran kegiatan {{ $user->role === App\Enums\UserRole::Akademik ? 'akademik' : 'pengasuhan' }} Anda.</span>
        </a>
    @endcan

    @can('manage-master')
        <a class="work-link" href="{{ route('santri.index') }}"><strong>Data Santri</strong><span>Tambah, ubah, atau arsipkan data santri.</span></a>
        <a class="work-link" href="{{ route('kegiatan.index') }}"><strong>Data Kegiatan</strong><span>Atur kegiatan, jenis, dan petugas yang mencatat.</span></a>
        <a class="work-link" href="{{ route('pengguna.index') }}"><strong>Data Pengguna</strong><span>Buat akun petugas dan atur perannya.</span></a>
        <a class="work-link" href="{{ route('status.index') }}"><strong>Status Kehadiran</strong><span>Atur pilihan status yang dipakai saat presensi.</span></a>
        <a class="work-link" href="{{ route('rekap.index') }}"><strong>Rekap Kehadiran</strong><span>Lihat rekap per kegiatan, per santri, dan cetak laporan.</span></a>
    @endcan

    @if($user->role === App\Enums\UserRole::Wakur)
        <a class="work-link" href="{{ route('rekap.index') }}"><strong>Rekap Kehadiran</strong><span>Telusuri data kehadiran berdasarkan periode, kegiatan, atau santri.</span></a>
        <a class="work-link" href="{{ route('rekap.kegiatan') }}"><strong>Rekap per Kegiatan</strong><span>Ringkasan jumlah kehadiran tiap kegiatan.</span></a>
        <a class="work-link" href="{{ route('rekap.students') }}"><strong>Rekap per Santri</strong><span>Total kehadiran setiap santri.</span></a>
        <a class="work-link" href="{{ route('rekap.print') }}"><strong>Cetak Laporan</strong><span>Cetak atau simpan rekap sebagai PDF.</span></a>
    @endif
</div>
@endsection
