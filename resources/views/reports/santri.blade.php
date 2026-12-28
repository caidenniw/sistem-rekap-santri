@extends('layouts.app')
@section('title', 'Rekap per Santri')
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Rekap per Santri</h1><p>Total kehadiran setiap santri pada periode terpilih. Pilih nama santri untuk melihat riwayatnya.</p></header>
    @if(isset($count))<a class="button primary" href="{{ route('rekap.print', array_replace($filters, ['mode' => 'santri']) + ['q' => $q]) }}">Buka versi cetak / PDF</a>@endif
</div>
@include('reports.tabs', ['active' => 'santri'])
@if(isset($count))
    @include('reports.heading')
    @include('reports.totals')
@endif
<details class="panel filter-panel no-print" @if(!isset($count)) open @endif>
    @include('reports.filter-summary')
    @include('reports.filter-form', ['action' => route('rekap.students'), 'showSearch' => true])
</details>
@if(isset($count))
    @if($students->isEmpty())
        <p class="panel">Tidak ada santri yang cocok dengan pencarian atau filter ini. Ubah kata pencarian atau filter.</p>
    @else
        @include('reports.student-table')
        {{ $students->links() }}
    @endif
@endif
@endsection
