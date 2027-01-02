@extends('layouts.app')
@section('title', $title)
@section('content')
@php($intro = [
    'santri' => 'Daftar santri yang dapat dipilih saat mengisi presensi. Santri yang diarsipkan tidak muncul lagi di presensi baru, tetapi riwayat dan rekapnya tetap tersimpan.',
    'kegiatan' => 'Kegiatan yang dicatat kehadirannya. Kolom "Dicatat oleh" menentukan petugas yang dapat mengisi presensi kegiatan tersebut.',
    'status' => 'Pilihan status yang dapat dipilih petugas saat mengisi presensi. Status HADIR dipakai untuk tombol "Isi Hadir" dan tidak dapat diarsipkan.',
    'pengguna' => 'Akun petugas yang dapat masuk ke sistem. Peran menentukan menu dan data yang dapat diakses.',
    'kelas' => 'Kelas santri untuk presensi pelajaran. Petugas akademik ditugaskan ke kelas lewat Data Pengguna; satu kelas hanya dipegang satu petugas.',
    'guru' => 'Guru yang mengajar mata pelajaran. Agar guru dapat mengisi presensi sendiri, buat akunnya di Data Pengguna dengan peran Guru.',
    'mapel' => 'Mata pelajaran yang dijadwalkan per kelas dan jam pelajaran.',
][$resource])
@php($noun = ['santri' => 'santri', 'kegiatan' => 'kegiatan', 'status' => 'status', 'pengguna' => 'pengguna', 'kelas' => 'kelas', 'guru' => 'guru', 'mapel' => 'mata pelajaran'][$resource])
@php($archiveText = [
    'santri' => 'Santri ini tidak akan muncul di daftar presensi baru. Riwayat dan rekap yang sudah ada tetap tersimpan, dan data dapat diaktifkan kembali kapan saja.',
    'kegiatan' => 'Kegiatan ini tidak muncul lagi di menu presensi petugas. Data presensi yang sudah tercatat tetap tersimpan, dan kegiatan dapat diaktifkan kembali kapan saja.',
    'status' => 'Status ini tidak dapat dipilih lagi saat mengisi presensi baru. Data lama yang memakai status ini tetap tersimpan, dan status dapat diaktifkan kembali kapan saja.',
    'pengguna' => 'Akun ini langsung keluar dari semua perangkat dan tidak dapat masuk sampai diaktifkan kembali.',
    'kelas' => 'Kelas ini tidak muncul lagi di jadwal dan presensi baru. Riwayat presensinya tetap tersimpan.',
    'guru' => 'Guru ini tidak dapat dipilih lagi di jadwal baru. Jadwal dan riwayat lama tetap tersimpan.',
    'mapel' => 'Mata pelajaran ini tidak dapat dipilih lagi di jadwal baru. Jadwal dan riwayat lama tetap tersimpan.',
][$resource])
@php($isUser = $resource === 'pengguna')
<div class="heading-row">
    <header class="page-heading"><h1>{{ ['santri' => 'Data Santri', 'kegiatan' => 'Data Kegiatan', 'status' => 'Status Kehadiran', 'pengguna' => 'Data Pengguna', 'kelas' => 'Data Kelas', 'guru' => 'Data Guru', 'mapel' => 'Data Mata Pelajaran'][$resource] }}</h1><p>{{ $intro }}</p></header>
    <a class="button primary" href="{{ route($resource.'.create') }}">Tambah {{ $noun }}</a>
</div>

@if($isUser)
    <details class="panel filter-panel">
        <summary class="filter-summary"><strong>Hak akses tiap peran</strong></summary>
        <div class="table-wrap plain">
            <table>
                <thead><tr><th scope="col">Peran</th><th scope="col">Yang bisa dilakukan</th></tr></thead>
                <tbody>
                    @foreach(App\Enums\UserRole::cases() as $role)
                        <tr><th scope="row">{{ $role->label() }}</th><td>{{ $role->description() }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="muted small-note">Akun admin tidak ditampilkan di daftar ini dan dikelola terpisah.</p>
    </details>
@endif

<search class="panel">
    <form method="get" action="{{ route($resource.'.index') }}" class="filters">
        <x-field name="q" label="Cari {{ $noun }}" type="search" :value="$search" :remember="false" maxlength="120" />
        <x-field name="state" label="Tampilkan" type="select">
            @foreach(['aktif' => 'Aktif', 'arsip' => $isUser ? 'Nonaktif' : 'Arsip', 'semua' => 'Semua'] as $key => $label)<option value="{{ $key }}" @selected($state === $key)>{{ $label }}</option>@endforeach
        </x-field>
        <div class="actions"><button class="button primary" type="submit">Terapkan</button><a class="button secondary" href="{{ route($resource.'.index') }}">Reset</a></div>
    </form>
</search>
@if($records->isEmpty())
    <div class="panel empty">
        @if($search === '' && $state === 'aktif')
            <p><strong>Belum ada {{ $noun }} aktif.</strong></p>
            <p class="muted">Klik tombol "Tambah {{ $noun }}" untuk menambahkan data pertama.</p>
        @else
            <p><strong>Tidak ada {{ $noun }} yang cocok dengan filter ini.</strong></p>
            <p class="muted">Ubah kata pencarian atau pilih status data lain.</p>
        @endif
    </div>
@else
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="master-caption">
        <table><caption id="master-caption">{{ $records->total() }} {{ $noun }} ditemukan</caption>
            <thead><tr>@foreach($columns as $heading)<th scope="col">{{ $heading }}</th>@endforeach<th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
            <tbody>@foreach($records as $record)<tr>
                @foreach($columns as $key => $heading)
                    @php($fieldValue = $record->{$key})
                    @php($display = $fieldValue instanceof App\Enums\ActivityCategory ? $fieldValue->recorder() : ($fieldValue instanceof BackedEnum ? $fieldValue->label() : ($fieldValue ?? '-')))
                    @if($loop->first)<th scope="row">{{ $display }}</th>@else<td>{{ $display }}</td>@endif
                @endforeach
                @php($displayName = $record->name ?? $record->label)
                <td>
                    <span class="badge {{ $record->is_active ? '' : 'neutral' }}">{{ $record->is_active ? 'Aktif' : ($isUser ? 'Nonaktif' : 'Arsip') }}</span>
                    @if($isUser && $record->is_active && $record->must_change_password)<span class="badge warn">Kata sandi sementara</span>@endif
                </td>
                <td><div class="actions row-actions">
                    <a class="button secondary" href="{{ route($resource.'.edit', $record) }}">Ubah<span class="visually-hidden"> {{ $displayName }}</span></a>
                    @php($verb = $record->is_active ? ($isUser ? 'Nonaktifkan' : 'Arsipkan') : 'Aktifkan')
                    @unless($resource === 'status' && $record->code === 'HADIR' && $record->is_active)
                    <form method="post" action="{{ route($resource.'.active', $record) }}"
                        @if($record->is_active)
                            data-confirm="{{ $verb }} {{ $displayName }}?"
                            data-confirm-text="{{ $archiveText }}"
                            data-confirm-action="{{ $verb }}"
                        @endif>
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $record->is_active ? '0' : '1' }}">
                        <button class="button {{ $record->is_active ? 'quiet' : 'secondary' }}" type="submit">{{ $verb }}<span class="visually-hidden"> {{ $displayName }}</span></button>
                    </form>
                    @endunless
                </div></td>
            </tr>@endforeach</tbody>
        </table>
    </div>
    {{ $records->links() }}
@endif
@endsection
