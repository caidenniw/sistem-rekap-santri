@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>{{ $title }}</h1><p>Kelola data yang dipakai untuk pencatatan dan laporan.</p></header>
    <a class="button primary" href="{{ route($resource.'.create') }}">Tambah {{ ['santri'=>'santri', 'kegiatan'=>'kegiatan', 'status'=>'status', 'pengguna'=>'pengguna'][$resource] }}</a>
</div>
<search class="panel">
    <form method="get" action="{{ route($resource.'.index') }}" class="filters">
        <x-field name="q" label="Cari" type="search" :value="$search" :remember="false" maxlength="120" />
        <x-field name="state" label="Keaktifan" type="select">
            @foreach(['aktif'=>'Aktif','arsip'=>'Arsip','semua'=>'Semua'] as $key => $label)<option value="{{ $key }}" @selected($state === $key)>{{ $label }}</option>@endforeach
        </x-field>
        <div class="actions"><button class="button secondary" type="submit">Terapkan</button><a href="{{ route($resource.'.index') }}">Reset</a></div>
    </form>
</search>
@if($records->isEmpty())
    <p class="panel">Tidak ada data pada filter ini. Ubah filter atau tambah data baru.</p>
@else
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="master-caption">
        <table><caption id="master-caption">{{ $title }} ({{ $records->total() }} hasil)</caption>
            <thead><tr>@foreach($columns as $heading)<th scope="col">{{ $heading }}</th>@endforeach<th scope="col">Keaktifan</th><th scope="col">Aksi</th></tr></thead>
            <tbody>@foreach($records as $record)<tr>
                @foreach($columns as $key => $heading)
                    @php($fieldValue = $record->{$key})
                    @php($display = $fieldValue instanceof BackedEnum ? $fieldValue->label() : match($fieldValue) {'izin'=>'Izin', 'sakit'=>'Sakit', null=>'—', default=>$fieldValue})
                    @if($loop->first)<th scope="row">{{ $display }}</th>@else<td>{{ $display }}</td>@endif
                @endforeach
                <td><span class="badge {{ $record->is_active ? '' : 'neutral' }}">{{ $record->is_active ? 'Aktif' : 'Arsip' }}</span></td>
                <td><div class="actions">
                    <a class="button secondary" href="{{ route($resource.'.edit', $record) }}">Edit</a>
                    <form method="post" action="{{ route($resource.'.active', $record) }}">@csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $record->is_active ? '0' : '1' }}">
                        <button class="button secondary" type="submit">{{ $record->is_active ? 'Arsipkan' : 'Aktifkan' }}</button>
                    </form>
                </div></td>
            </tr>@endforeach</tbody>
        </table>
    </div>
    {{ $records->links() }}
@endif
@endsection
