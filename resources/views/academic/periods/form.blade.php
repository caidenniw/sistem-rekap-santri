@extends('layouts.app')
@section('title', 'Jam Pelajaran')
@section('content')
<header class="page-heading"><h1>{{ $record ? 'Ubah' : 'Tambah' }} jam pelajaran</h1><p>Bidang bertanda * wajib diisi.</p></header>
<form method="post" action="{{ $record ? route('jam-pelajaran.update', $record) : route('jam-pelajaran.store') }}" class="panel form-panel">
    @csrf @if($record)@method('PATCH')@endif
    <x-field name="weekday" label="Hari" type="select" required>
        @foreach(App\Enums\Weekday::cases() as $day)
            <option value="{{ $day->value }}" @selected((int) old('weekday', $weekday) === $day->value)>{{ $day->label() }}</option>
        @endforeach
    </x-field>
    <x-field name="period_number" label="Jam ke-" type="number" :value="$record?->period_number" min="1" max="20" required />
    <x-field name="starts_at" label="Jam mulai" type="time" :value="$record ? substr($record->starts_at, 0, 5) : null" required />
    <x-field name="ends_at" label="Jam selesai" type="time" :value="$record ? substr($record->ends_at, 0, 5) : null" hint="Selisihnya adalah durasi satu jam pelajaran pada hari itu." required />
    <div class="actions"><button class="button primary" type="submit">{{ $record ? 'Simpan perubahan' : 'Simpan' }}</button><a class="button secondary" href="{{ route('jam-pelajaran.index') }}">Batal</a></div>
</form>
@endsection
