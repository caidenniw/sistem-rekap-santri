@extends('layouts.app')
@section('title', 'Riwayat perubahan presensi')
@section('content')
<div class="heading-row"><header class="page-heading"><h1>Riwayat perubahan presensi</h1><p>{{ $record->student->name }} — {{ $activity->name }} — {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d/m/Y') }}</p></header>
<a href="{{ route('presensi.show', $back) }}" class="button secondary">Kembali ke presensi</a></div>
<p class="muted">Menampilkan pengisian pertama dan setiap perubahan status santri ini, terbaru di atas.</p>
<div class="table-wrap" tabindex="0" role="region" aria-labelledby="history-caption"><table>
    <caption id="history-caption">Riwayat pengisian dan perubahan status</caption>
    <thead><tr><th scope="col">Waktu</th><th scope="col">Petugas</th><th scope="col">Dari</th><th scope="col">Menjadi</th><th scope="col">Alasan</th></tr></thead>
    <tbody>@foreach($changes as $change)<tr>
        <th scope="row">{{ $change->created_at->format('d/m/Y H:i') }} WIB</th><td>{{ $change->actor->name }}</td><td>{{ $change->fromStatus?->label ?? 'Belum diisi' }}</td><td>{{ $change->toStatus->label }}</td><td>{{ $change->reason ?? '-' }}</td>
    </tr>@endforeach</tbody>
</table></div>
{{ $changes->links() }}
@endsection
