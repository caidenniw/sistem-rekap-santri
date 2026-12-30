@extends('layouts.app')
@section('title', 'Riwayat perubahan')
@section('content')
<header class="page-heading">
    <h1>Riwayat perubahan</h1>
    <p>{{ $record->student->name }} · Kelas {{ $class->name }} · jam ke-{{ $period }} {{ $slot['title'] }} · {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d/m/Y') }}</p>
</header>
@if($changes->isEmpty())
    <p class="panel">Belum ada riwayat perubahan.</p>
@else
    <div class="table-wrap" tabindex="0" role="region" aria-label="Riwayat perubahan status">
        <table>
            <thead><tr><th scope="col">Waktu</th><th scope="col">Dari</th><th scope="col">Menjadi</th><th scope="col">Oleh</th><th scope="col">Alasan</th></tr></thead>
            <tbody>
            @foreach($changes as $change)
                <tr>
                    <td>{{ $change->created_at->translatedFormat('d/m/Y H:i') }}</td>
                    <td>{{ $change->fromStatus?->label ?? 'Belum diisi' }}</td>
                    <td>{{ $change->toStatus->label }}</td>
                    <td>{{ $change->actor->name }}</td>
                    <td>{{ $change->reason ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $changes->links() }}
@endif
<p><a class="button secondary" href="{{ route('presensi-akademik.show', ['class' => $class->id, 'date' => $date, 'period' => $period]) }}">Kembali ke presensi</a></p>
@endsection
