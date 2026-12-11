<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · Rekap Kegiatan Santri</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}">
    <script src="{{ asset('app.js') }}" defer></script>
</head>
<body class="@yield('body-class')">
    <a class="skip" href="#utama">Lewati ke isi</a>
    @auth
        <div class="app-shell">
            <aside class="side no-print">
                <a class="brand" href="{{ route('dashboard') }}"><span class="seal" aria-hidden="true">R</span><span>Rekap Kegiatan<br>Santri</span></a>
                <div class="desktop-menu">@include('layouts.menu')</div>
                <details class="mobile-menu"><summary>Menu</summary>@include('layouts.menu')</details>
            </aside>
            <div class="app-area">
                <header class="app-header no-print"><span>Pondok Pesantren Syech Ahmad Chatib Al Minangkabawi</span><strong>{{ auth()->user()->role->label() }}</strong></header>
    @endauth
    <main id="utama" class="@auth content @else public-content @endauth" tabindex="-1">
        @auth
            @unless(request()->routeIs('dashboard'))
                <a class="breadcrumb no-print" href="{{ route('dashboard') }}">Beranda</a>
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
    @auth </div></div> @endauth
</body>
</html>
