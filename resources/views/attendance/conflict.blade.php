@extends('layouts.app')
@section('title', 'Presensi sudah berubah')
@section('content')
<section class="panel">
    <h1>Presensi sudah berubah</h1>
    <p>{{ $message }}</p>
    @if($attempted)
        <p>Perubahan Anda belum tersimpan karena petugas lain lebih dulu menyimpan data terbaru. Periksa perbedaannya di bawah.</p>
        <h2>Isian yang belum tersimpan</h2>
        @php
            $visibleReasonIds = collect($attempted)->where('needs_reason', true)->pluck('student_id')->all();
        @endphp
        <div class="table-wrap" tabindex="0" role="region" aria-labelledby="attempted-caption">
            <table>
                <caption id="attempted-caption">Perbandingan status terbaru dengan pilihan Anda</caption>
                <thead><tr><th scope="col">Santri</th><th scope="col">Status terbaru</th><th scope="col">Pilihan Anda</th><th scope="col">Alasan perubahan</th></tr></thead>
                <tbody>@foreach($attempted as $row)<tr>
                    <th scope="row">{{ $row['name'] }}</th>
                    <td>{{ $row['from'] }}</td>
                    <td>{{ $row['to'] }}</td>
                    <td>
                        @if($row['needs_reason'])
                            <label class="visually-hidden" for="conflict-reason-{{ $row['student_id'] }}">Alasan perubahan untuk {{ $row['name'] }}</label>
                            <input id="conflict-reason-{{ $row['student_id'] }}" class="conflict-reason" type="text" name="reasons[{{ $row['student_id'] }}]" value="{{ $row['reason'] }}" maxlength="255" required form="conflict-resubmit">
                        @else
                            {{ $row['reason'] ?: '-' }}
                        @endif
                    </td>
                </tr>@endforeach</tbody>
            </table>
        </div>
        <p class="muted small-note">{{ $visibleReasonIds !== [] ? 'Jika disimpan ulang, pilihan Anda akan menggantikan status terbaru. Perubahan pada status yang sudah tersimpan tercatat sebagai koreksi beserta alasannya.' : 'Jika disimpan ulang, pilihan Anda akan disimpan sebagai isian baru.' }}</p>
        <div class="actions">
            <form id="conflict-resubmit" method="post" action="{{ $saveUrl }}">
                @csrf @method('PUT')
                <input type="hidden" name="revision" value="{{ $latestRevision }}">
                @foreach($payload['statuses'] as $studentId => $statusId)
                    <input type="hidden" name="statuses[{{ $studentId }}]" value="{{ $statusId ?? '' }}">
                @endforeach
                @foreach($payload['reasons'] as $studentId => $reason)
                    @if($reason !== null && $reason !== '' && ! in_array((int) $studentId, $visibleReasonIds, true))
                        <input type="hidden" name="reasons[{{ $studentId }}]" value="{{ $reason }}">
                    @endif
                @endforeach
                <button class="button primary" type="submit">Simpan isian saya</button>
            </form>
            <a class="button secondary" href="{{ $reloadUrl ?? route('presensi.show', $params) }}">Muat ulang halaman</a>
        </div>
    @else
        <p>Data terbaru sudah sama dengan pilihan Anda. Muat ulang halaman untuk melanjutkan.</p>
        <a class="button primary" href="{{ $reloadUrl ?? route('presensi.show', $params) }}">Muat ulang halaman</a>
    @endif
</section>
@endsection
