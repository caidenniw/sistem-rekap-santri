@extends('layouts.app')
@section('title', $title)
@section('content')
@php($noun = ['santri' => 'santri', 'kegiatan' => 'kegiatan', 'status' => 'status kehadiran', 'pengguna' => 'pengguna', 'kelas' => 'kelas', 'guru' => 'guru', 'mapel' => 'mata pelajaran'][$resource])
@php($displayName = $record ? ($record->name ?? $record->label) : null)
<header class="page-heading"><h1>{{ $record ? 'Ubah' : 'Tambah' }} {{ $noun }}</h1><p>@if($record){{ $displayName }} · @endif Bidang bertanda * wajib diisi.</p></header>
<form method="post" action="{{ $record ? route($resource.'.update', $record) : route($resource.'.store') }}" class="panel form-panel">
    @csrf @if($record)@method('PATCH')@endif
    @if($record && $resource === 'pengguna')<h2>Data akun</h2>@endif
    @if($resource === 'santri')
        <x-field name="student_number" label="Kode santri / NIS" :value="$record?->student_number" maxlength="32" hint="Nomor unik tiap santri, misalnya NIS. Dipakai untuk mencari santri saat mengisi presensi." required />
    @endif
    @if($resource !== 'status')
        <x-field name="name" :label="['kegiatan' => 'Nama kegiatan', 'pengguna' => 'Nama lengkap', 'kelas' => 'Nama kelas', 'guru' => 'Nama guru', 'mapel' => 'Nama mata pelajaran'][$resource] ?? 'Nama santri'" :value="$record?->name" :maxlength="$resource === 'kegiatan' ? '100' : ($resource === 'kelas' ? '60' : '120')" :hint="$resource === 'kegiatan' ? 'Contoh: Tahfiz, Salat Subuh. PBM kini dicatat per kelas dan jam pelajaran.' : ($resource === 'kelas' ? 'Contoh: 7.1, 8.1, 9.2.' : null)" required />
    @endif
    @if($resource === 'santri')
        <x-field name="class_id" label="Kelas" type="select" hint="Kelas menentukan jadwal pelajaran santri ini. Kosongkan bila belum ditentukan.">
            <option value="">Belum ada kelas</option>
            @foreach($classes ?? [] as $classOption)
                <option value="{{ $classOption->id }}" @selected((string) old('class_id', $record?->class_id) === (string) $classOption->id)>{{ $classOption->name }}{{ $classOption->is_active ? '' : ' (arsip)' }}</option>
            @endforeach
        </x-field>
    @endif
    @if($resource === 'guru')
        <x-field name="code" label="Kode/NIP (opsional)" :value="$record?->code" maxlength="32" />
    @endif
    @if($resource === 'mapel')
        <x-field name="code" label="Kode mata pelajaran" :value="$record?->code" maxlength="32" hint="Contoh: MTK, BIND, FIQIH." required />
    @endif
    @if($resource === 'kegiatan')
        @if($locked ?? false)
            <dl class="facts">
                <div><dt>Jenis kegiatan</dt><dd>{{ $record->group->label() }}</dd></div>
                <div><dt>Dicatat oleh</dt><dd>{{ $record->category->recorder() }}</dd></div>
            </dl>
            <p class="muted small-note">Jenis dan bagian tidak dapat diubah karena kegiatan ini sudah memiliki data presensi. Jika perlu kegiatan lain, arsipkan kegiatan ini lalu buat kegiatan baru dengan nama berbeda.</p>
        @else
            <x-field name="group" label="Jenis kegiatan" type="select" hint="Dipakai untuk mengelompokkan rekap." required>
                <option value="">Pilih jenis kegiatan</option>
                @foreach(App\Enums\ActivityGroup::cases() as $group)
                    @continue($group === App\Enums\ActivityGroup::Pbm)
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
            <x-field name="code" label="Kode status" maxlength="24" pattern="[A-Z0-9_]+" hint="Huruf besar tanpa spasi, misalnya IZIN. Kode tidak dapat diubah setelah disimpan. Gunakan HADIR hanya untuk status hadir." required />
        @endif
        <x-field name="label" label="Nama status" :value="$record?->label" maxlength="60" hint="Teks yang dilihat petugas, misalnya Izin." required />
    @endif
    @if($resource === 'pengguna')
        <x-field name="email" label="Email" type="email" :value="$record?->email" maxlength="254" spellcheck="false" hint="Alamat email untuk masuk. Harus unik; tidak harus email aktif." required />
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
            @if($record)<p class="muted small-note">Jika peran diubah, pengguna ini akan langsung keluar dan perlu masuk ulang. Riwayat presensi yang pernah dicatat tetap tersimpan.</p>@endif
        </fieldset>
        <div data-role-only="guru">
            <x-field name="teacher_id" label="Data guru (wajib untuk peran Guru)" type="select" hint="Akun ini hanya dapat mengisi presensi pada jadwal milik guru yang dipilih.">
                <option value="">Pilih guru</option>
                @foreach($teachers ?? [] as $teacherOption)
                    @php($usedByOther = $teacherOption->user_id && (int) $teacherOption->user_id !== (int) ($record?->id ?? 0))
                    <option value="{{ $teacherOption->id }}" @selected((int) old('teacher_id', $record?->teacher?->id) === $teacherOption->id) @disabled($usedByOther)>{{ $teacherOption->name }}{{ $teacherOption->code ? ' ('.$teacherOption->code.')' : '' }}{{ $usedByOther ? ' — sudah punya akun' : '' }}</option>
                @endforeach
            </x-field>
            @if(($teachers ?? collect())->isEmpty())<p class="muted small-note">Belum ada guru aktif. Buat dulu di <a href="{{ route('guru.index') }}">Data Guru</a>.</p>@endif
        </div>
        <fieldset class="field role-choice" data-role-only="akademik" @error('class_ids') aria-invalid="true" aria-describedby="class_ids-help" @enderror>
            <legend>Kelas yang ditugaskan (petugas akademik)</legend>
            <p class="muted small-note">Hanya berlaku bila peran di atas Petugas akademik. Satu kelas hanya dipegang satu petugas; kelas yang sudah dipegang petugas lain harus dilepas dulu dari akun petugas itu.</p>
            @php($selectedClasses = collect(old('class_ids', $record?->assignedClasses->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id))
            @forelse($classes ?? [] as $classOption)
                @php($heldByOther = $classOption->officer_id && (int) $classOption->officer_id !== (int) ($record?->id ?? 0))
                <label class="choice">
                    <input type="checkbox" name="class_ids[]" value="{{ $classOption->id }}" @checked($selectedClasses->contains($classOption->id)) @disabled($heldByOther)>
                    <span><strong>Kelas {{ $classOption->name }}</strong>@if($heldByOther)<small>Sudah ditugaskan ke {{ $classOption->officer?->name }}</small>@endif</span>
                </label>
            @empty
                <p class="muted small-note">Belum ada kelas aktif. Buat dulu di <a href="{{ route('kelas.index') }}">Data Kelas</a>.</p>
            @endforelse
            @error('class_ids')<span class="field-error" id="class_ids-help">{{ $message }}</span>@enderror
        </fieldset>
        @if(!empty($rolesWithoutActivity))
            <p class="notice" role="note">Belum ada kegiatan aktif untuk {{ collect($rolesWithoutActivity)->map(fn ($role) => App\Enums\UserRole::from($role)->label())->join(', ') }}. Akun tetap dapat dibuat, tetapi menu Presensi baru akan terisi setelah kegiatan ditambahkan atau diaktifkan di <a href="{{ route('kegiatan.index') }}">Data Kegiatan</a>.</p>
        @endif
        @unless($record)
            @include('master.password-fields', ['prefix' => 'create'])
            <p class="muted small-note">Catat email dan kata sandi sementara ini, lalu berikan kepada yang bersangkutan secara pribadi. Kata sandi tidak dapat dilihat lagi setelah disimpan. Saat pertama masuk, pengguna wajib membuat kata sandi baru.</p>
        @endunless
    @endif
    <div class="actions"><button class="button primary" type="submit">{{ $record ? 'Simpan perubahan' : 'Simpan' }}</button><a class="button secondary" href="{{ route($resource.'.index') }}">Batal</a></div>
</form>
@if($resource === 'pengguna' && $record)
    <form class="panel form-panel" method="post" action="{{ route('pengguna.password', $record) }}" aria-labelledby="reset-title">
        @csrf @method('PUT')
        <h2 id="reset-title">Atur ulang kata sandi</h2><p class="muted">Gunakan bagian ini jika pengguna lupa kata sandi. Pengguna akan langsung keluar dari semua perangkat dan wajib membuat kata sandi baru saat masuk berikutnya.</p>
        @include('master.password-fields', ['prefix' => 'reset'])
        <p class="muted small-note">Sampaikan kata sandi sementara ini kepada pengguna secara pribadi.</p>
        <button class="button secondary" type="submit">Simpan kata sandi sementara</button>
    </form>
@endif
@endsection
