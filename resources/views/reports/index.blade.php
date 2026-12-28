@extends('layouts.app')
@section('title', 'Rekap Kehadiran')
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Rekap Kehadiran</h1><p>Telusuri data kehadiran berdasarkan periode, kegiatan, atau santri.</p></header>
    @if(isset($rows))<a class="button primary" href="{{ route('rekap.print', array_replace($filters, ['mode' => 'periode'])) }}">Buka versi cetak / PDF</a>@endif
</div>
@include('reports.tabs', ['active' => 'periode'])
@if(isset($rows))
    @include('reports.heading')
    @include('reports.totals')
@endif
<details class="panel filter-panel no-print" @if(!isset($rows)) open @endif>
    @include('reports.filter-summary')
    @include('reports.filter-form', ['action' => route('rekap.index'), 'keepStudent' => true, 'showPick' => true, 'showSearch' => false])
</details>
@if(isset($rows))
    @if($student) @include('reports.detail') @else @include('reports.activities') @endif
    @if($rows instanceof \Illuminate\Contracts\Pagination\Paginator) {{ $rows->links() }} @endif
@endif
@endsection
