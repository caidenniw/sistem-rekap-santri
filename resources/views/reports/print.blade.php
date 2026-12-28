@extends('layouts.app')
@section('title', 'Cetak rekap kehadiran')
@section('content')
@php
    $back = match ($mode) {
        'kegiatan' => route('rekap.kegiatan', $filters),
        'santri' => route('rekap.students', $filters + ['q' => $q ?? '']),
        'santri-detail' => route('rekap.santri', array_replace($filters, ['student' => $student->id])),
        default => route('rekap.index', $filters),
    };
    $title = match ($mode) {
        'kegiatan' => 'Rekap per Kegiatan',
        'santri' => 'Rekap per Santri',
        'santri-detail' => 'Rekap Santri',
        default => 'Rekap Kehadiran',
    };
@endphp
<div class="actions no-print print-actions">
    <button class="button primary" type="button" data-print-report hidden>Cetak / Simpan PDF</button>
    <a class="button secondary" href="{{ $back }}">Kembali ke rekap</a>
    <noscript><p>Pilih Cetak dari menu browser untuk menyimpan atau mencetak laporan ini.</p></noscript>
</div>
<header class="page-heading print-heading">
    <h1>Laporan kehadiran santri</h1>
    <p>Pondok Pesantren Syech Ahmad Chatib Al Minangkabawi</p>
    <p>Disiapkan pada {{ now()->format('d/m/Y H:i') }} WIB</p>
</header>
@include('reports.heading', ['reportTitle' => $title, 'printHeading' => true])
@include('reports.totals')
@if($mode === 'kegiatan')
    @include('reports.matrix')
@elseif($mode === 'santri')
    @include('reports.student-table', ['showActions' => false])
@elseif($mode === 'santri-detail')
    @include('reports.detail')
@elseif($student)
    @include('reports.detail')
@else
    @include('reports.activities')
@endif
@endsection
