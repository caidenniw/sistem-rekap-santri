<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · Rekap Kegiatan Santri</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}?v={{ filemtime(public_path('app.css')) }}">
    <script src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}" defer></script>
</head>
<body class="@yield('body-class')">
    <a class="skip" href="#utama">Lewati ke isi</a>
    @auth
        <div class="app-shell">
            <aside class="side no-print">
                <a class="brand" href="{{ route('dashboard') }}"><span class="seal" aria-hidden="true">R</span><span>Rekap Kegiatan<br>Santri</span></a>
                <div class="desktop-menu">@include('layouts.menu')</div>
                <details class="mobile-menu">
                    <summary>Menu</summary>
                    <div class="mobile-panel">
                        <p class="mobile-user">Masuk sebagai <strong>{{ auth()->user()->name }}</strong></p>
                        @include('layouts.menu')
                    </div>
                </details>
            </aside>
            <div class="app-area">
                <header class="app-header no-print">
                    <span>Pondok Pesantren Syech Ahmad Chatib Al Minangkabawi</span>
                    <span class="who"><strong>{{ auth()->user()->name }}</strong>@if(mb_strtolower(trim(auth()->user()->name)) !== mb_strtolower(auth()->user()->role->label())) · {{ auth()->user()->role->label() }}@endif</span>
                </header>
    @endauth
    <main id="utama" class="@auth content @else public-content @endauth" tabindex="-1">
        @auth
            @unless(request()->routeIs('dashboard'))
                <a class="breadcrumb no-print" href="{{ route('dashboard') }}">Kembali ke Beranda</a>
            @endunless
        @endauth
        @if(session('status')) <p class="notice no-print" role="status">{{ session('status') }}</p> @endif
        @if($errors->any())
            <section class="notice error" tabindex="-1" data-error-summary aria-label="Periksa formulir">
                <strong>Periksa kembali isian.</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </section>
        @endif
        @yield('content')
    </main>
    @auth </div></div>
        <dialog class="confirm-dialog no-print" aria-labelledby="confirm-title" aria-describedby="confirm-text" data-confirm-dialog>
            <form method="dialog">
                <h2 id="confirm-title"></h2>
                <p id="confirm-text"></p>
                <div class="actions">
                    <button class="button secondary" value="cancel" autofocus>Batal</button>
                    <button class="button danger" value="ok" data-confirm-ok></button>
                </div>
            </form>
        </dialog>
    @endauth
</body>
</html>
