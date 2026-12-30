@extends('layouts.app')
@section('title', 'Jam Pelajaran')
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Jam Pelajaran</h1><p>Satuan jam pelajaran per hari. Durasi tiap jam bebas diatur, misalnya 45 menit, dan boleh berbeda antarhari (Jumat biasanya lebih sedikit).</p></header>
    <a class="button primary" href="{{ route('jam-pelajaran.create') }}">Tambah jam pelajaran</a>
</div>
@foreach(App\Enums\Weekday::cases() as $weekday)
    <section class="panel" aria-labelledby="hari-{{ $weekday->value }}">
        <div class="section-row">
            <h2 id="hari-{{ $weekday->value }}">{{ $weekday->label() }}</h2>
            <a class="button secondary" href="{{ route('jam-pelajaran.create', ['weekday' => $weekday->value]) }}">Tambah jam {{ $weekday->label() }}</a>
        </div>
        @php($dayPeriods = $periods->get($weekday->value) ?? collect())
        @if($dayPeriods->isEmpty())
            <p class="muted">Belum ada jam pelajaran pada hari {{ $weekday->label() }}.</p>
        @else
            <ul class="today-list" role="list">
                @foreach($dayPeriods as $period)
                    <li>
                        <div><strong>Jam ke-{{ $period->period_number }}</strong><span class="muted">{{ $period->timeLabel() }}</span></div>
                        <span></span>
                        <span class="actions row-actions">
                            <a class="button secondary" href="{{ route('jam-pelajaran.edit', $period) }}">Ubah</a>
                            <form method="post" action="{{ route('jam-pelajaran.destroy', $period) }}" data-confirm="Hapus jam ke-{{ $period->period_number }} hari {{ $weekday->label() }}?" data-confirm-action="Hapus">
                                @csrf @method('DELETE')
                                <button class="button quiet" type="submit">Hapus</button>
                            </form>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endforeach
@endsection
