@extends('layouts.app')
@section('title', 'Rekapitulasi kehadiran')
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Rekapitulasi kehadiran</h1><p>Telusuri catatan tersimpan menurut periode, kegiatan, atau santri.</p></header>
    @if(isset($rows))<a class="button primary" href="{{ route('rekap.print', array_replace($filters, ['mode' => 'periode'])) }}">Buka versi cetak</a>@endif
</div>
@if(isset($rows))
    @include('reports.heading', ['reportTitle' => 'Rekap kehadiran'])
    @include('reports.totals')
@endif
<details class="panel filter-panel no-print" @if(!isset($rows)) open @endif>
    @include('reports.filter-summary')
    @include('reports.filter-form', ['action' => route('rekap.index'), 'keepStudent' => true, 'showSearch' => false])
</details>
@if(isset($rows))
    @if($student) @include('reports.detail') @else @include('reports.activities') @endif
    @if($rows instanceof \Illuminate\Contracts\Pagination\Paginator) {{ $rows->links() }} @endif
@endif
@endsection
