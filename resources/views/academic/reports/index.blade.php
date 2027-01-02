@extends('layouts.app')
@section('title', 'Rekap Akademik')
@section('content')
<header class="page-heading">
    <h1>Rekap Akademik</h1>
    <p>Presensi pelajaran per kelas dan jam pelajaran, {{ \Illuminate\Support\Carbon::parse($from)->translatedFormat('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($to)->translatedFormat('d/m/Y') }}.</p>
</header>
<search class="panel">
    <form method="get" action="{{ route('rekap-akademik.index') }}" class="filters">
        <x-field name="from" label="Dari tanggal" type="date" :value="$from" :remember="false" required />
        <x-field name="to" label="Sampai tanggal" type="date" :value="$to" :remember="false" required />
        <x-field name="class_id" label="Kelas" type="select" :remember="false">
            <option value="">Semua kelas{{ ['akademik' => ' yang ditugaskan', 'guru' => ' yang diajar'][auth()->user()->role->value] ?? '' }}</option>
            @foreach($classes as $classOption)
                <option value="{{ $classOption->id }}" @selected($selected && $selected->id === $classOption->id)>Kelas {{ $classOption->name }}</option>
            @endforeach
        </x-field>
        <div class="actions"><button class="button primary" type="submit">Tampilkan</button></div>
    </form>
</search>

<section class="panel" aria-labelledby="progres-title">
    <h2 id="progres-title">Progres pengisian per kelas per hari</h2>
    @if($progress->isEmpty())
        <p class="muted">Tidak ada jam pelajaran terjadwal pada periode dan kelas ini.</p>
    @else
        <div class="table-wrap plain" tabindex="0" role="region" aria-label="Progres pengisian">
            <table>
                <thead><tr><th scope="col">Tanggal</th><th scope="col">Kelas</th><th scope="col">Jam terjadwal</th><th scope="col">Sudah diisi</th><th scope="col">Belum diisi</th></tr></thead>
                <tbody>
                @foreach($progress as $row)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($row['date'])->translatedFormat('l, d/m/Y') }}</td>
                        <td>Kelas {{ $row['class'] }}</td>
                        <td>{{ $row['scheduled'] }}</td>
                        <td>{{ $row['filled'] }}</td>
                        <td>@if($row['scheduled'] - $row['filled'] > 0)<span class="badge warn">{{ $row['scheduled'] - $row['filled'] }} jam</span>@else<span class="badge">Lengkap</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="panel" aria-labelledby="total-title">
    <h2 id="total-title">Total kehadiran</h2>
    @if($totals->isEmpty())
        <p class="muted">Belum ada presensi pelajaran tersimpan pada periode ini.</p>
    @else
        <dl class="stats">
            @foreach($totals as $total)
                <div><dt>{{ $total->label }}</dt><dd>{{ $total->total }}</dd></div>
            @endforeach
        </dl>
    @endif
</section>

@php($statusCodes = $statuses->pluck('label', 'code'))
@foreach([
    ['id' => 'santri', 'title' => 'Per santri', 'groups' => $perStudent, 'label' => fn ($key) => $studentNames[$key] ?? 'Santri #'.$key],
    ['id' => 'mapel', 'title' => 'Per mata pelajaran / kegiatan', 'groups' => $perSubject, 'label' => fn ($key) => $key],
    ['id' => 'guru', 'title' => 'Per guru', 'groups' => $perTeacher, 'label' => fn ($key) => $key],
] as $section)
    <section class="panel" aria-labelledby="rekap-{{ $section['id'] }}">
        <h2 id="rekap-{{ $section['id'] }}">{{ $section['title'] }}</h2>
        @if($section['groups']->isEmpty())
            <p class="muted">Belum ada data pada periode ini.</p>
        @else
            <div class="table-wrap plain" tabindex="0" role="region" aria-label="{{ $section['title'] }}">
                <table>
                    <thead><tr><th scope="col">{{ $section['title'] }}</th>@foreach($statusCodes as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($section['groups'] as $key => $rowsForKey)
                        @php($byCode = $rowsForKey->pluck('total', 'code'))
                        <tr>
                            <th scope="row">{{ $section['label']($key) }}</th>
                            @foreach($statusCodes as $code => $label)<td>{{ $byCode[$code] ?? 0 }}</td>@endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endforeach
@endsection
