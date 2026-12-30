@extends('layouts.app')
@section('title', 'Kalender Akademik')
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Kalender Akademik</h1><p>Tanggal yang menyimpang dari jadwal mingguan: libur, atau jadwal khusus (memakai jadwal hari lain dan/atau sesi tambahan).</p></header>
    <a class="button primary" href="{{ route('kalender-akademik.create') }}">Tambah tanggal khusus</a>
</div>
@if($days->isEmpty())
    <p class="panel">Belum ada tanggal khusus. Semua tanggal mengikuti jadwal mingguan biasa.</p>
@else
    <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar kalender akademik">
        <table>
            <thead><tr><th scope="col">Tanggal</th><th scope="col">Jenis</th><th scope="col">Jadwal dasar</th><th scope="col">Catatan</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
            <tbody>
            @foreach($days as $day)
                <tr>
                    <th scope="row">{{ $day->calendar_date->translatedFormat('l, d/m/Y') }}</th>
                    <td><span class="badge {{ $day->type->value === 'holiday' ? 'warn' : '' }}">{{ $day->type->label() }}</span></td>
                    <td>{{ $day->type->value !== 'custom' ? '—' : ($day->base_weekday === null ? 'Jadwal hari itu' : ($day->base_weekday === 0 ? 'Tanpa jadwal dasar' : 'Jadwal '.App\Enums\Weekday::from($day->base_weekday)->label())) }}</td>
                    <td>{{ $day->note ?? '—' }}</td>
                    <td><div class="actions row-actions">
                        <a class="button secondary" href="{{ route('kalender-akademik.show', $day) }}">Kelola sesi</a>
                        <a class="button secondary" href="{{ route('kalender-akademik.edit', $day) }}">Ubah</a>
                        <form method="post" action="{{ route('kalender-akademik.destroy', $day) }}" data-confirm="Hapus tanggal khusus ini?" data-confirm-text="Tanggal itu kembali mengikuti jadwal mingguan biasa dan sesi khususnya dihapus." data-confirm-action="Hapus">
                            @csrf @method('DELETE')
                            <button class="button quiet" type="submit">Hapus</button>
                        </form>
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $days->links() }}
@endif
@endsection
