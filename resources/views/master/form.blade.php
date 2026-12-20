@extends('layouts.app')
@section('title', $title)
@section('content')
@php($noun = ['santri' => 'santri', 'kegiatan' => 'kegiatan', 'status' => 'status kehadiran', 'pengguna' => 'pengguna'][$resource])
<header class="page-heading"><h1>{{ $record ? 'Ubah' : 'Tambah' }} {{ $noun }}</h1><p>Bidang bertanda * wajib diisi.</p></header>
<form method="post" action="{{ $record ? route($resource.'.update', $record) : route($resource.'.store') }}" class="panel form-panel">
    @csrf @if($record)@method('PATCH')@endif
    @if($record && $resource === 'pengguna')<h2>Data akun</h2>@endif
    @if($resource === 'santri')
        <x-field name="student_number" label="Kode santri / NIS" :value="$record?->student_number" maxlength="32" hint="Nomor unik tiap santri, misalnya NIS. Dipakai untuk mencari santri di presensi." required />
    @endif
    @if($resource !== 'status')
        <x-field name="name" :label="$resource === 'kegiatan' ? 'Nama kegiatan' : ($resource === 'pengguna' ? 'Nama lengkap' : 'Nama santri')" :value="$record?->name" :maxlength="$resource === 'kegiatan' ? '100' : '120'" :hint="$resource === 'kegiatan' ? 'Contoh: PBM, Tahfiz, Salat Subuh.' : null" required />
    @endif
    @if($resource === 'kegiatan')
        @if($locked ?? false)
            <dl class="facts">
                <div><dt>Jenis</dt><dd>{{ $record->group->label() }}</dd></div>
                <div><dt>Dicatat oleh</dt><dd>{{ $record->category->recorder() }}</dd></div>
            </dl>
            <p class="muted small-note">Jenis dan bagian tidak bisa diubah karena kegiatan ini sudah punya data presensi. Jika salah, arsipkan lalu buat kegiatan baru.</p>
        @else
            <x-field name="group" label="Jenis kegiatan" type="select" hint="Dipakai untuk mengelompokkan rekap." required>
                <option value="">Pilih jenis</option>
                @foreach(App\Enums\ActivityGroup::cases() as $group)
                    <option value="{{ $group->value }}" @selected(old('group', $record?->group->value) === $group->value)>{{ $group->label() }}</option>
                @endforeach
            </x-field>
            <x-field name="category" label="Dicatat oleh" type="select" hint="Kegiatan hanya muncul di menu presensi petugas yang dipilih di sini." required>
                <option value="">Pilih petugas</option>
                @foreach(App\Enums\ActivityCategory::cases() as $category)
                    <option value="{{ $category->value }}" @selected(old('category', $record?->category->value) === $category->value)>{{ $category->recorder() }} ({{ $category->label() }})</option>
                @endforeach
            </x-field>
        @endif
    @endif
    @if($resource === 'status')
        @if($record)
            <dl class="facts"><div><dt>Kode</dt><dd>{{ $record->code }}</dd></div></dl>
        @else
            <x-field name="code" label="Kode status" maxlength="24" pattern="[A-Z0-9_]+" hint="Huruf besar tanpa spasi, misalnya IZIN. Kode tidak bisa diubah setelah disimpan. Gunakan HADIR hanya untuk status hadir." required />
        @endif
        <x-field name="label" label="Nama status" :value="$record?->label" maxlength="60" hint="Teks yang dilihat petugas, misalnya Izin." required />
    @endif
    @if($resource === 'pengguna')
        <x-field name="email" label="Email" type="email" :value="$record?->email" maxlength="254" spellcheck="false" hint="Dipakai untuk masuk. Tidak harus email aktif, tetapi harus unik." required />
        @php($currentRole = old('role', $record?->role->value))
        <fieldset class="field role-choice" @error('role') aria-invalid="true" aria-describedby="role-help" @enderror>
            <legend>Peran <span aria-hidden="true">*</span></legend>
            @foreach(App\Enums\UserRole::cases() as $role)
                @continue($role === App\Enums\UserRole::Admin)
                <label class="choice">
                    <input type="radio" name="role" value="{{ $role->value }}" @checked($currentRole === $role->value) required>
                    <span><strong>{{ $role->label() }}</strong><small>{{ $role->description() }}</small></span>
                </label>
            @endforeach
            @error('role')<span class="field-error" id="role-help">{{ $message }}</span>@enderror
            @if($record)<p class="muted small-note">Jika peran diubah, akun ini akan dikeluarkan dan perlu masuk ulang. Riwayat presensi yang pernah dicatat tetap tersimpan.</p>@endif
        </fieldset>
        @unless($record)
            @include('master.password-fields', ['prefix' => 'create'])
            <p class="muted small-note">Setelah disimpan, berikan email dan kata sandi sementara ini kepada yang bersangkutan secara pribadi. Saat pertama masuk, ia wajib membuat kata sandi sendiri.</p>
        @endunless
    @endif
    <div class="actions"><button class="button primary" type="submit">{{ $record ? 'Simpan perubahan' : 'Simpan' }}</button><a href="{{ route($resource.'.index') }}">Batal</a></div>
</form>
@if($resource === 'pengguna' && $record)
    <form class="panel form-panel" method="post" action="{{ route('pengguna.password', $record) }}" aria-labelledby="reset-title">
        @csrf @method('PUT')
        <h2 id="reset-title">Atur ulang kata sandi</h2><p class="muted">Pakai ini jika petugas lupa kata sandi. Ia akan dikeluarkan dari semua perangkat dan wajib mengganti kata sandi sementara ini saat masuk.</p>
        @include('master.password-fields', ['prefix' => 'reset'])
        <button class="button secondary" type="submit">Simpan kata sandi sementara</button>
    </form>
@endif
@endsection
