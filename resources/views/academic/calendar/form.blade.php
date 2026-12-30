@extends('layouts.app')
@section('title', 'Kalender Akademik')
@section('content')
<header class="page-heading"><h1>{{ $record ? 'Ubah' : 'Tambah' }} tanggal khusus</h1><p>Bidang bertanda * wajib diisi.</p></header>
<form method="post" action="{{ $record ? route('kalender-akademik.update', $record) : route('kalender-akademik.store') }}" class="panel form-panel">
    @csrf @if($record)@method('PATCH')@endif
    <x-field name="calendar_date" label="Tanggal" type="date" :value="$record?->calendar_date->toDateString()" required />
    <x-field name="type" label="Jenis hari" type="select" hint="Libur berarti tidak ada sesi pelajaran sama sekali pada tanggal itu." required>
        @foreach(App\Enums\CalendarDayType::cases() as $type)
            <option value="{{ $type->value }}" @selected(old('type', $record?->type->value ?? 'custom') === $type->value)>{{ $type->label() }}</option>
        @endforeach
    </x-field>
    <x-field name="base_weekday" label="Jadwal dasar (untuk jadwal khusus)" type="select" hint="Misalnya hari Senin memakai jadwal Jumat. Sesi tambahan/ditiadakan diatur setelah tanggal ini tersimpan.">
        <option value="" @selected(old('base_weekday', $record?->base_weekday) === null || old('base_weekday', $record?->base_weekday) === '')>Jadwal hari itu sendiri</option>
        <option value="0" @selected((string) old('base_weekday', $record?->base_weekday) === '0')>Tanpa jadwal dasar (hanya sesi tambahan)</option>
        @foreach(App\Enums\Weekday::cases() as $day)
            <option value="{{ $day->value }}" @selected((string) old('base_weekday', $record?->base_weekday) === (string) $day->value)>Memakai jadwal {{ $day->label() }}</option>
        @endforeach
    </x-field>
    <x-field name="note" label="Catatan (opsional)" :value="$record?->note" maxlength="255" hint="Contoh: Class meeting, libur semester, ujian." />
    <div class="actions"><button class="button primary" type="submit">{{ $record ? 'Simpan perubahan' : 'Simpan' }}</button><a class="button secondary" href="{{ route('kalender-akademik.index') }}">Batal</a></div>
</form>
@endsection
