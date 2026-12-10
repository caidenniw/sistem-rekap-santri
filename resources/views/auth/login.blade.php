@extends('layouts.app')
@section('title', 'Masuk')
@section('body-class', 'login-page')
@section('content')
<section class="login-frame">
    <header class="login-identity">
        <span class="seal" aria-hidden="true">R</span>
        <div><p class="login-pondok">Pondok Pesantren<br>Syech Ahmad Chatib Al Minangkabawi</p>
        <p class="login-display">Rekap<br> Kegiatan Santri</p></div>
        <p class="login-caption">Satu tempat untuk mencatat dan melihat kehadiran santri pada kegiatan akademik dan pengasuhan.</p>
    </header>
    <section class="login-form" aria-labelledby="masuk">
        <h1 id="masuk">Masuk ke akun</h1>
        <p class="muted">Gunakan akun yang diberikan oleh pesantren.</p>
        <form method="post" action="{{ route('login.store') }}" aria-labelledby="masuk">
            @csrf
            <x-field name="email" label="Email" type="email" autocomplete="username" spellcheck="false" enterkeyhint="next" maxlength="254" required />
            <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password" enterkeyhint="done" required />
            <button class="button primary" type="submit">Masuk</button>
        </form>
        <p class="login-help">Lupa kata sandi? Hubungi admin pesantren.</p>
        <p class="login-help"><a href="{{ route('profil') }}">Kenali Pondok Pesantren &rarr;</a></p>
    </section>
</section>
@endsection
