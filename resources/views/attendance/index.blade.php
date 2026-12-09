@extends('layouts.app')
@section('title', 'Presensi')
@section('content')
<header class="page-heading"><h1>Presensi</h1><p>{{ $category->label() }}. Pilih kegiatan dan tanggal untuk mulai mencatat.</p></header>
@if($activities->isEmpty())
    <p class="panel">Belum ada kegiatan yang bisa dicatat. Hubungi admin.</p>
@else
    <form class="panel form-panel" action="{{ route('presensi.index') }}" method="get">
        <x-field name="activity_id" label="Kegiatan" type="select" required>
            <option value="">Pilih kegiatan</option>
            @foreach($activities as $activity)<option value="{{ $activity->id }}" @selected((string) filter_var(old('activity_id'), FILTER_VALIDATE_INT) === (string) $activity->id)>{{ $activity->name }}{{ $activity->is_active ? '' : ' (arsip)' }}</option>@endforeach
        </x-field>
        <x-field name="date" label="Tanggal kegiatan" type="date" :value="$today" min="1000-01-01" :max="$today" required />
        <button class="button primary" type="submit">Buka daftar presensi</button>
    </form>
@endif
@endsection
