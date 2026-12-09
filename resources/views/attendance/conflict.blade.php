@extends('layouts.app')
@section('title', 'Presensi berubah')
@section('content')
<section class="panel">
    <h1>Presensi berubah</h1>
    <p>{{ $message }}</p>
    <p>Perubahan dari halaman ini tidak disimpan. Setelah memuat ulang, periksa status terbaru sebelum mengisi kembali.</p>
    <a class="button primary" href="{{ route('presensi.show', $params) }}">Muat ulang sesi</a>
</section>
@endsection
