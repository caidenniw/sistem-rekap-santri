@extends('layouts.app')
@section('title', 'Rekap per Kegiatan')
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Rekap per Kegiatan</h1><p>Ringkasan jumlah kehadiran setiap kegiatan pada periode terpilih.</p></header>
    @if(isset($count))<a class="button primary" href="{{ route('rekap.print', array_replace($filters, ['mode' => 'kegiatan'])) }}">Buka versi cetak / PDF</a>@endif
</div>
@include('reports.tabs', ['active' => 'kegiatan'])
@if(isset($count))
    @include('reports.heading')
    @include('reports.totals')
@endif
<details class="panel filter-panel no-print" @if(!isset($count)) open @endif>
    @include('reports.filter-summary')
    @include('reports.filter-form', ['action' => route('rekap.kegiatan'), 'showSearch' => false])
</details>
@if(isset($count))
    @if($matrixActivities->isEmpty())
        <p class="panel">Belum ada kegiatan pada filter ini.</p>
    @else
        @include('reports.matrix')
    @endif
@endif
@endsection
