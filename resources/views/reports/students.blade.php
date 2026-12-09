@extends('layouts.app')
@section('title', 'Pilih santri')
@section('content')
<div class="heading-row"><header class="page-heading"><h1>Pilih santri</h1><p>Cari kode atau nama tanpa mengubah filter laporan yang sudah dipilih.</p></header>
<a class="button secondary" href="{{ route('rekap.index', $filters) }}">Kembali ke rekap</a></div>
<search class="panel"><form class="filters" method="get" action="{{ route('rekap.students') }}">
    @foreach($filters as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
    <x-field name="q" label="Cari santri" type="search" :value="$q" :remember="false" maxlength="120" />
    <div class="actions"><button type="submit" class="button primary">Cari</button></div>
</form></search>
@if($students->isEmpty())<p class="panel">Tidak ada santri yang cocok. Ubah kata pencarian atau kembali ke rekap.</p>
@else
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="pick-caption"><table>
        <caption id="pick-caption">Hasil pencarian santri</caption>
        <thead><tr><th scope="col">Nama</th><th scope="col">Kode santri</th><th scope="col">Aksi</th></tr></thead>
        <tbody>@foreach($students as $candidate)<tr><th scope="row">{{ $candidate->name }}{{ $candidate->is_active ? '' : ' (arsip)' }}</th><td>{{ $candidate->student_number }}</td><td><a class="button secondary" href="{{ route('rekap.index', array_replace($filters, ['student_id'=>$candidate->id])) }}" aria-label="Pilih {{ $candidate->name }}">Pilih</a></td></tr>@endforeach</tbody>
    </table></div>
    {{ $students->links() }}
@endif
@endsection
