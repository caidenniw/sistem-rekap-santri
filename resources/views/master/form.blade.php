@extends('layouts.app')
@section('title', $title)
@section('content')
<header class="page-heading"><h1>{{ $record ? 'Edit' : 'Tambah' }} {{ strtolower($title) }}</h1><p>Bidang bertanda * wajib diisi.</p></header>
<form method="post" action="{{ $record ? route($resource.'.update', $record) : route($resource.'.store') }}" class="panel form-panel">
    @csrf @if($record)@method('PATCH')@endif
    @if($resource === 'santri')
        <x-field name="student_number" label="Kode santri" :value="$record?->student_number" maxlength="32" required />
    @endif
    @if($resource !== 'status')
        <x-field name="name" :label="$resource === 'kegiatan' ? 'Nama kegiatan' : 'Nama'" :value="$record?->name" :maxlength="$resource === 'kegiatan' ? '100' : '120'" required />
    @endif
    @if($resource === 'kegiatan')
        @if($record)
            <p><strong>Jenis:</strong> {{ $record->group->label() }}</p>
            <p><strong>Petugas:</strong> {{ $record->category->label() }}</p>
        @else
            <x-field name="group" label="Jenis kegiatan" type="select" required>
                <option value="">Pilih jenis</option>
                @foreach(App\Enums\ActivityGroup::cases() as $group)
                    <option value="{{ $group->value }}" @selected(old('group') === $group->value)>{{ $group->label() }}</option>
                @endforeach
            </x-field>
            <x-field name="category" label="Petugas" type="select" required>
                <option value="">Pilih petugas</option>
                @foreach(App\Enums\ActivityCategory::cases() as $category)
                    <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </x-field>
        @endif
    @endif
    @if($resource === 'status')
        @if($record)<p><strong>Status:</strong> {{ $record->label }} ({{ $record->code }})</p>
        @else
            <x-field name="code" label="Kode status" maxlength="24" pattern="[A-Z0-9_]+" hint="Huruf besar, angka, atau garis bawah. Gunakan HADIR hanya untuk status hadir." required />
            <x-field name="label" label="Nama status" maxlength="60" required />
        @endif
    @endif
    @if($resource === 'pengguna')
        <x-field name="email" label="Email" type="email" :value="$record?->email" maxlength="254" spellcheck="false" required />
        @if($record)<p><strong>Peran:</strong> {{ $record->role->label() }}</p>
        @else
            <x-field name="role" label="Peran" type="select" required>
                <option value="">Pilih peran</option>
                @foreach(App\Enums\UserRole::cases() as $role)
                    @unless($role === App\Enums\UserRole::Admin)<option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>@endunless
                @endforeach
            </x-field>
            @include('master.password-fields', ['prefix' => 'create'])
        @endif
    @endif
    <div class="actions"><button class="button primary" type="submit">Simpan</button><a href="{{ route($resource.'.index') }}">Kembali ke daftar</a></div>
</form>
@if($resource === 'pengguna' && $record)
    <form class="panel form-panel" method="post" action="{{ route('pengguna.password', $record) }}" aria-labelledby="reset-title">
        @csrf @method('PUT')
        <h2 id="reset-title">Atur ulang kata sandi</h2><p class="muted">Sesi lama akan berakhir. Bagikan kata sandi sementara secara privat.</p>
        @include('master.password-fields', ['prefix' => 'reset'])
        <button class="button secondary" type="submit">Simpan kata sandi sementara</button>
    </form>
@endif
@endsection
