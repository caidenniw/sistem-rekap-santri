@extends('layouts.app')
@section('title', $title)
@section('content')
@php($intro = [
    'santri' => 'Daftar santri yang muncul di halaman presensi. Santri yang diarsipkan tidak muncul lagi di presensi baru, tetapi riwayatnya tetap ada di rekap.',
    'kegiatan' => 'Kegiatan yang dicatat kehadirannya. Kolom "Dicatat oleh" menentukan petugas mana yang melihat kegiatan ini di menu presensinya.',
    'status' => 'Pilihan status yang bisa dipilih petugas saat mengisi presensi. Status HADIR dipakai untuk tombol pengisian cepat.',
    'pengguna' => 'Akun petugas yang bisa masuk ke sistem. Peran menentukan menu dan data yang bisa dilihat.',
][$resource])
@php($noun = ['santri' => 'santri', 'kegiatan' => 'kegiatan', 'status' => 'status', 'pengguna' => 'pengguna'][$resource])
@php($isUser = $resource === 'pengguna')
<div class="heading-row">
    <header class="page-heading"><h1>{{ ['santri' => 'Data Santri', 'kegiatan' => 'Data Kegiatan', 'status' => 'Status Kehadiran', 'pengguna' => 'Data Pengguna'][$resource] }}</h1><p>{{ $intro }}</p></header>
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
        <p class="muted small-note">Akun admin tidak tampil di daftar ini dan dibuat oleh pengelola sistem. Jenis peran baru perlu ditambahkan oleh pengembang.</p>
    </details>
@endif

<search class="panel">
    <form method="get" action="{{ route($resource.'.index') }}" class="filters">
        <x-field name="q" label="Cari {{ $noun }}" type="search" :value="$search" :remember="false" maxlength="120" />
        <x-field name="state" label="Tampilkan" type="select">
            @foreach(['aktif' => 'Aktif saja', 'arsip' => $isUser ? 'Nonaktif saja' : 'Arsip saja', 'semua' => 'Semua'] as $key => $label)<option value="{{ $key }}" @selected($state === $key)>{{ $label }}</option>@endforeach
        </x-field>
        <div class="actions"><button class="button secondary" type="submit">Terapkan</button><a href="{{ route($resource.'.index') }}">Reset</a></div>
    </form>
</search>
@if($records->isEmpty())
    <div class="panel empty">
        @if($search === '' && $state === 'aktif')
            <p><strong>Belum ada {{ $noun }} aktif.</strong></p>
            <p class="muted">Mulai dengan menekan tombol Tambah {{ $noun }}.</p>
        @else
            <p>Tidak ada data pada filter ini. Ubah pencarian atau pilih "Semua".</p>
        @endif
    </div>
@else
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="master-caption">
        <table><caption id="master-caption">{{ $records->total() }} {{ $noun }} ditemukan</caption>
            <thead><tr>@foreach($columns as $heading)<th scope="col">{{ $heading }}</th>@endforeach<th scope="col">Keadaan</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
            <tbody>@foreach($records as $record)<tr>
                @foreach($columns as $key => $heading)
                    @php($fieldValue = $record->{$key})
                    @php($display = $fieldValue instanceof App\Enums\ActivityCategory ? $fieldValue->recorder() : ($fieldValue instanceof BackedEnum ? $fieldValue->label() : ($fieldValue ?? '—')))
                    @if($loop->first)<th scope="row">{{ $display }}</th>@else<td>{{ $display }}</td>@endif
                @endforeach
                <td>
                    <span class="badge {{ $record->is_active ? '' : 'neutral' }}">{{ $record->is_active ? 'Aktif' : ($isUser ? 'Nonaktif' : 'Arsip') }}</span>
                    @if($isUser && $record->is_active && $record->must_change_password)<span class="badge warn">Belum ganti sandi</span>@endif
                </td>
                <td><div class="actions row-actions">
                    <a class="button secondary" href="{{ route($resource.'.edit', $record) }}">Ubah<span class="visually-hidden"> {{ $record->name ?? $record->label }}</span></a>
                    @php($verb = $record->is_active ? ($isUser ? 'Nonaktifkan' : 'Arsipkan') : 'Aktifkan')
                    @unless($resource === 'status' && $record->code === 'HADIR' && $record->is_active)
                    <form method="post" action="{{ route($resource.'.active', $record) }}"
                        @if($record->is_active)
                            data-confirm="{{ $verb }} {{ $isUser ? 'akun' : $noun }} {{ $record->name ?? $record->label }}?"
                            data-confirm-text="{{ $isUser ? 'Akun ini langsung dikeluarkan dan tidak bisa masuk sampai diaktifkan kembali.' : 'Data ini tidak muncul lagi di presensi baru. Riwayat dan rekap yang sudah ada tetap tersimpan, dan bisa diaktifkan kembali kapan saja.' }}"
                            data-confirm-action="{{ $verb }}"
                        @endif>
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $record->is_active ? '0' : '1' }}">
                        <button class="button {{ $record->is_active ? 'quiet' : 'secondary' }}" type="submit">{{ $verb }}<span class="visually-hidden"> {{ $record->name ?? $record->label }}</span></button>
                    </form>
                    @endunless
                </div></td>
            </tr>@endforeach</tbody>
        </table>
    </div>
    {{ $records->links() }}
@endif
@endsection
