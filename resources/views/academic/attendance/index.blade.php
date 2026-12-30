@extends('layouts.app')
@section('title', 'Jadwal Hari Ini')
@section('content')
<header class="page-heading">
    <h1>Jadwal Hari Ini</h1>
    <p>Presensi pelajaran kelas yang ditugaskan kepada Anda — {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d F Y') }}.</p>
</header>
<search class="panel">
    <form method="get" action="{{ route('presensi-akademik.index') }}" class="filters">
        <x-field name="date" label="Tanggal" type="date" :value="$date" :max="today()->toDateString()" :remember="false" required />
        <div class="actions"><button class="button primary" type="submit">Tampilkan</button></div>
    </form>
</search>
@if($holiday)
    <p class="panel"><strong>Libur.</strong> Tidak ada sesi pelajaran pada tanggal ini.@if($calendarDay?->note) {{ $calendarDay->note }}@endif</p>
@elseif($rows->isEmpty())
    <p class="panel">Belum ada kelas yang ditugaskan kepada Anda. Hubungi admin untuk menugaskan kelas lewat Data Pengguna.</p>
@else
    @if($calendarDay && $calendarDay->type->value === 'custom')
        <p class="notice" role="note">Jadwal khusus pada tanggal ini.@if($calendarDay->note) {{ $calendarDay->note }}@endif</p>
    @endif
    @foreach($rows as $row)
        <section class="panel" aria-labelledby="kelas-{{ $row['class']->id }}">
            <div class="section-row">
                <h2 id="kelas-{{ $row['class']->id }}">Kelas {{ $row['class']->name }}</h2>
                <span class="muted">{{ $row['student_total'] }} santri aktif</span>
            </div>
            @if($row['slots']->isEmpty())
                <p class="muted">Tidak ada jadwal pelajaran untuk kelas ini pada tanggal tersebut.</p>
            @else
                <ul class="today-list" role="list">
                    @foreach($row['slots'] as $slot)
                        <li>
                            <div>
                                <strong>Jam ke-{{ $slot['period_number'] }} · {{ $slot['title'] }}</strong>
                                <span class="muted">{{ $slot['time_label'] ?? 'Jam belum diatur' }}@if($slot['teacher_name']) — {{ $slot['teacher_name'] }}@endif</span>
                            </div>
                            <span @class(['badge', 'neutral' => $slot['filled'] === 0, 'warn' => $slot['filled'] > 0 && $slot['filled'] < $row['student_total']])>
                                {{ $slot['filled'] === 0 ? 'Belum diisi' : ($slot['filled'] >= $row['student_total'] ? 'Lengkap' : $slot['filled'].' dari '.$row['student_total'].' santri') }}
                            </span>
                            <a class="button {{ $slot['filled'] === 0 ? 'primary' : 'secondary' }}" href="{{ route('presensi-akademik.show', ['class' => $row['class']->id, 'date' => $date, 'period' => $slot['period_number']]) }}">
                                {{ $slot['filled'] === 0 ? 'Isi presensi' : 'Lihat / ubah' }}<span class="visually-hidden"> kelas {{ $row['class']->name }} jam ke-{{ $slot['period_number'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
@endif
@endsection
