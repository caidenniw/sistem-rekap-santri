@extends('layouts.app')
@section('title', 'Rekap '.$student->name)
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Rekap {{ $student->name }}</h1><p>{{ $student->student_number }} · riwayat kehadiran pada periode terpilih.</p></header>
    @if(isset($count))<a class="button primary" href="{{ route('rekap.print', array_replace($filters, ['mode' => 'santri-detail'])) }}">Buka versi cetak</a>@endif
</div>
@if(isset($count))
    @include('reports.heading', ['reportTitle' => 'Rekap santri'])
    @include('reports.totals')
@endif
<details class="panel filter-panel no-print" @if(!isset($count)) open @endif>
    @include('reports.filter-summary')
    @include('reports.filter-form', ['action' => route('rekap.santri', ['student' => $student]), 'showSearch' => false])
</details>
@if(isset($count))
    @include('reports.detail')
    {{ $rows->links() }}
@endif
@endsection
