@extends('layouts.app')
@section('title', 'Jadwal Pelajaran')
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Jadwal Pelajaran</h1><p>Jadwal mingguan per kelas. Mata pelajaran beberapa jam diinput sekali sebagai rentang, tersimpan per jam.</p></header>
    <a class="button primary" href="{{ route('jadwal.create', ['class_id' => $class?->id, 'weekday' => $weekday]) }}">Tambah jadwal</a>
</div>
<search class="panel">
    <form method="get" action="{{ route('jadwal.index') }}" class="filters">
        <x-field name="class_id" label="Kelas" type="select" :remember="false">
            @foreach($classes as $classOption)
                <option value="{{ $classOption->id }}" @selected($class && $class->id === $classOption->id)>Kelas {{ $classOption->name }}</option>
            @endforeach
        </x-field>
        <x-field name="weekday" label="Hari" type="select" :remember="false">
            @foreach(App\Enums\Weekday::cases() as $day)
                <option value="{{ $day->value }}" @selected($weekday === $day->value)>{{ $day->label() }}</option>
            @endforeach
        </x-field>
        <div class="actions"><button class="button primary" type="submit">Tampilkan</button></div>
    </form>
</search>
@if(! $class)
    <p class="panel">Belum ada kelas aktif. Buat dulu di <a href="{{ route('kelas.index') }}">Data Kelas</a>.</p>
@elseif($periods->isEmpty())
    <p class="panel">Belum ada jam pelajaran hari {{ App\Enums\Weekday::from($weekday)->label() }}. Atur dulu di <a href="{{ route('jam-pelajaran.index') }}">Jam Pelajaran</a>.</p>
@else
    <section class="panel" aria-labelledby="jadwal-title">
        <h2 id="jadwal-title">Kelas {{ $class->name }} — {{ App\Enums\Weekday::from($weekday)->label() }}</h2>
        <ul class="today-list" role="list">
            @foreach($periods as $period)
                @php($schedule = $schedules->get($period->period_number))
                <li>
                    <div>
                        <strong>Jam ke-{{ $period->period_number }} · {{ $period->timeLabel() }}</strong>
                        <span class="muted">{{ $schedule ? $schedule->subject->name.($schedule->teacher ? ' — '.$schedule->teacher->name : '') : 'Belum ada mata pelajaran' }}</span>
                    </div>
                    <span class="badge {{ $schedule ? '' : 'neutral' }}">{{ $schedule ? 'Terjadwal' : 'Kosong' }}</span>
                    <span class="actions row-actions">
                        @if($schedule)
                            <a class="button secondary" href="{{ route('jadwal.edit', $schedule) }}">Ubah</a>
                            <form method="post" action="{{ route('jadwal.destroy', $schedule) }}" data-confirm="Hapus jadwal jam ke-{{ $period->period_number }}?" data-confirm-action="Hapus">
                                @csrf @method('DELETE')
                                <button class="button quiet" type="submit">Hapus</button>
                            </form>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
