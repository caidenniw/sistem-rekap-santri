@extends('layouts.app')
@section('title', 'Jadwal Mengajar')
@section('content')
<header class="page-heading">
    <h1>Jadwal Mengajar</h1>
    <p>Jadwal mingguan Anda{{ $teacher ? ' ('.$teacher->name.')' : '' }}. Libur dan jadwal khusus mengikuti Kalender Akademik.</p>
</header>
@if(! $teacher)
    <p class="panel">Akun Anda belum ditautkan ke data guru. Hubungi admin untuk menautkannya lewat Data Pengguna.</p>
@elseif($days->isEmpty())
    <p class="panel">Belum ada jadwal mengajar untuk Anda. Hubungi admin untuk mengisinya di Jadwal Pelajaran.</p>
@else
    @foreach($days as $weekday => $blocks)
        <section class="panel" aria-labelledby="hari-{{ $weekday }}">
            <h2 id="hari-{{ $weekday }}">{{ App\Enums\Weekday::from($weekday)->label() }}</h2>
            <ul class="timeline" role="list">
                @foreach($blocks as $block)
                    @php([$start, $end] = [$block->first(), $block->last()])
                    <li>
                        <strong>Jam ke-{{ $start['period'] }}{{ $block->count() > 1 ? '–'.$end['period'] : '' }} · {{ $start['title'] }} · Kelas {{ $start['classes'] }}</strong>
                        <span>@if($start['time'] && $end['time']){{ substr($start['time']->starts_at, 0, 5) }}–{{ substr($end['time']->ends_at, 0, 5) }}@else Jam belum diatur @endif</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
@endif
@endsection
