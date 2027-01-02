@extends('layouts.app')
@php($isTeacher = $user->role === App\Enums\UserRole::Guru)
@section('title', $isTeacher ? 'Mengajar Hari Ini' : 'Jadwal Hari Ini')
@section('content')
<header class="page-heading">
    <h1>{{ $isTeacher ? 'Mengajar Hari Ini' : 'Jadwal Hari Ini' }}</h1>
    <p>{{ $isTeacher ? 'Kelas dan jam yang Anda ajar' : 'Presensi pelajaran kelas yang ditugaskan kepada Anda' }} — {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d F Y') }}.</p>
</header>
<search class="panel">
    <form method="get" action="{{ route('presensi-akademik.index') }}" class="filters">
        <x-field name="date" label="Tanggal" type="date" :value="$date" :max="today()->toDateString()" :remember="false" required />
        <div class="actions"><button class="button primary" type="submit">Tampilkan</button></div>
    </form>
</search>
@if($holiday)
    <p class="panel"><strong>Libur.</strong> Tidak ada sesi pelajaran pada tanggal ini.@if($calendarDay?->note) {{ $calendarDay->note }}@endif</p>
@elseif($calendarDay?->type->value === 'custom')
    <p class="notice" role="note">Jadwal khusus pada tanggal ini.@if($calendarDay->note) {{ $calendarDay->note }}@endif</p>
@endif
@if($isTeacher)
    @if(! $user->teacher)
        <p class="panel">Akun Anda belum ditautkan ke data guru. Hubungi admin untuk menautkannya lewat Data Pengguna.</p>
    @elseif($blocks->isNotEmpty())
        <section class="panel" aria-label="Jadwal mengajar">@include('academic.attendance.blocks')</section>
    @elseif(! $holiday)
        <p class="panel">Anda tidak punya jam mengajar pada tanggal ini. Lihat <a href="{{ route('jadwal-mengajar') }}">jadwal mengajar mingguan</a>.</p>
    @endif
@elseif($classes->isEmpty())
    <p class="panel">Belum ada kelas yang ditugaskan kepada Anda. Hubungi admin untuk menugaskan kelas lewat Data Pengguna.</p>
@else
    @php($byClass = $blocks->groupBy(fn ($block) => $block['classes']->first()->id))
    @foreach($classes as $class)
        @continue($holiday && ! $byClass->has($class->id))
        <section class="panel" aria-labelledby="kelas-{{ $class->id }}">
            <div class="section-row">
                <h2 id="kelas-{{ $class->id }}">Kelas {{ $class->name }}</h2>
                @if($byClass->has($class->id))<span class="muted">{{ $byClass[$class->id]->first()['student_total'] }} santri aktif</span>@endif
            </div>
            @if($byClass->has($class->id))
                @include('academic.attendance.blocks', ['blocks' => $byClass[$class->id], 'showTeacher' => true])
            @else
                <p class="muted">Tidak ada jadwal pelajaran untuk kelas ini pada tanggal tersebut.</p>
            @endif
        </section>
    @endforeach
@endif
@endsection
