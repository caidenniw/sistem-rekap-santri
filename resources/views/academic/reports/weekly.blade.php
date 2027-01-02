@extends('layouts.app')
@section('title', 'Absen Mingguan Kelas')
@section('content')
<header class="page-heading">
    <h1>Absen Mingguan{{ $class ? ' Kelas '.$class->name : '' }}</h1>
    <p>{{ $monday->translatedFormat('d F Y') }} – {{ $monday->copy()->addDays(5)->translatedFormat('d F Y') }}</p>
</header>
<search class="panel no-print">
    <form method="get" action="{{ route('rekap-akademik.kelas') }}" class="filters">
        <x-field name="class_id" label="Kelas" type="select" :remember="false">
            @foreach($classes as $option)
                <option value="{{ $option->id }}" @selected($class?->id === $option->id)>Kelas {{ $option->name }}</option>
            @endforeach
        </x-field>
        <x-field name="date" label="Minggu yang memuat tanggal" type="date" :value="$date" :remember="false" required />
        <div class="actions"><button class="button primary" type="submit">Tampilkan</button><button class="button secondary" type="button" data-print-report hidden>Cetak</button></div>
    </form>
</search>
@if(! $class)
    <p class="panel">Belum ada kelas yang dapat ditampilkan.</p>
@elseif($days->isEmpty())
    <p class="panel">Tidak ada jam pelajaran pada minggu ini.</p>
@elseif($students->isEmpty())
    <p class="panel">Belum ada santri di kelas ini.</p>
@else
    <div class="table-wrap" tabindex="0" role="region" aria-label="Absen mingguan kelas {{ $class->name }}">
        <table class="week-sheet">
            <thead>
                <tr>
                    <th scope="col" rowspan="2">Nama</th>
                    @foreach($days as $day)<th scope="colgroup" colspan="{{ $day['entries']->count() }}" class="day-start">{{ $day['date']->translatedFormat('l, d/m') }}</th>@endforeach
                    <th scope="colgroup" colspan="{{ $statuses->count() }}" class="day-start">Jumlah jam</th>
                </tr>
                <tr>
                    @foreach($days as $day)
                        @foreach($day['entries'] as $entry)<th scope="col" @class(['day-start' => $loop->first])>{{ $entry['period'] }}</th>@endforeach
                    @endforeach
                    @foreach($statuses as $status)<th scope="col" @class(['day-start' => $loop->first])><abbr title="{{ $status->label }}">{{ $letters[$status->id] }}</abbr></th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($students as $student)
                    <tr>
                        <th scope="row">{{ $student->name }}<small>{{ $student->student_number }}</small></th>
                        @foreach($days as $day)
                            @foreach($day['entries'] as $entry)
                                @php($statusId = $cells[$entry['key'].'|'.$day['key']][$student->id] ?? null)
                                @php($left = isset($leaving[$day['key']][$student->id][$entry['period']]))
                                <td @class(['day-start' => $loop->first, 'left' => $left, 'absent' => $statusId && $statusId !== $presentId])>@if($statusId)<abbr title="{{ $statuses->firstWhere('id', $statusId)?->label }}{{ $left ? ', padahal hadir pada jam sebelumnya' : '' }}">{{ $letters[$statusId] ?? '?' }}</abbr>@endif</td>
                            @endforeach
                        @endforeach
                        @foreach($statuses as $status)<td @class(['day-start' => $loop->first])>{{ $counts[$student->id][$status->id] ?? 0 }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th scope="row">Mapel / guru</th>
                    @foreach($days as $day)
                        @foreach($day['blocks'] as $block)
                            <td colspan="{{ count($block['periods']) }}" @class(['day-start' => $loop->first])>{{ $block['title'] }}<small>{{ $block['teacher_name'] ?? '-' }}</small></td>
                        @endforeach
                    @endforeach
                    <td colspan="{{ $statuses->count() }}" class="day-start"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <p class="muted small-note">Keterangan: @foreach($statuses as $status){{ $letters[$status->id] }} = {{ $status->label }}; @endforeach kotak kosong = belum diisi. Kotak bergaris tebal = Alpa setelah hadir pada jam sebelumnya di hari yang sama (indikasi cabut).</p>
    @if($leavers->isNotEmpty())
        <section class="panel" aria-labelledby="cabut-title">
            <h2 id="cabut-title">Indikasi cabut minggu ini</h2>
            <ul class="timeline" role="list">
                @foreach($leavers as $leaver)
                    <li><strong>{{ $leaver['name'] }}</strong><span>{{ $leaver['day'] }}, jam ke-{{ $leaver['periods'] }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif
@endif
@endsection
