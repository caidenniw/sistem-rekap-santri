@extends('layouts.app')
@section('title', 'Ganti kata sandi')
@section('content')
<header class="page-heading"><h1>Ganti kata sandi</h1><p>@if(auth()->user()->must_change_password) Buat kata sandi baru untuk melanjutkan. Menu lain terbuka setelah kata sandi diganti. @else Mengganti kata sandi akan mengeluarkan Anda dari perangkat lain. @endif</p></header>
<form class="panel form-panel" method="post" action="{{ route('password.update') }}">
    @csrf @method('PUT')
    <x-field name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" required />
    <x-field name="password" label="Kata sandi baru" type="password" autocomplete="new-password" minlength="12" hint="Minimal 12 karakter dan berbeda dari kata sandi saat ini." required />
    <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" minlength="12" required />
    <button class="button primary" type="submit">Simpan kata sandi</button>
</form>
@endsection
