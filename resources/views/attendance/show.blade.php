@extends('layouts.app')
@section('title', 'Presensi '.$activity->name)
@section('body-class', 'attendance-page')
@section('content')
<div class="heading-row">
    <header class="page-heading"><h1>Presensi {{ $activity->name }}</h1><p>{{ $activity->category->label() }} · {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }} @if(!$activity->is_active) · Kegiatan arsip @endif</p></header>
    <a class="button secondary" href="{{ route('presensi.index') }}">Pilih sesi lain</a>
</div>
<details class="panel filter-panel roster-search" @if($filters['q'] !== '') open @endif>
    <summary class="filter-summary"><strong>Cari santri</strong>@if($filters['q'] !== '') <span>{{ $filters['q'] }}</span>@endif</summary>
    <search><form class="filters" action="{{ route('presensi.show', ['activity'=>$activity, 'date'=>$date]) }}" method="get">
    <x-field name="q" label="Cari nama atau kode santri" type="search" :value="$filters['q']" :remember="false" maxlength="120" enterkeyhint="search" />
    <div class="actions"><button class="button secondary" type="submit">Cari</button></div>
    </form></search>
</details>
@if($statuses->isEmpty())<p class="notice">Belum ada status aktif. Hubungi admin. Status lama tetap ditampilkan.</p>@endif
@if($students->isEmpty())
    <p class="panel">Tidak ada peserta pada daftar ini. Ubah pencarian atau hubungi admin jika belum ada santri aktif.</p>
@else
    <form class="roster-form" method="post" action="{{ route('presensi.show', $params) }}" aria-labelledby="roster-heading" data-attendance-form>
        @csrf @method('PUT')
        @php
            $submittedRevision = filter_var(old('revision'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        @endphp
        <input type="hidden" name="revision" value="{{ $submittedRevision === false ? ($session?->revision ?? 0) : $submittedRevision }}">
        <header class="roster-heading">
            <div>
                <h2 id="roster-heading">Daftar presensi</h2>
                <p class="muted">{{ $records->count() }} dari {{ $students->count() }} tersimpan di halaman ini</p>
            </div>
            @if($hadir && $activity->is_active)
                <button class="button secondary" type="button" data-fill-attendance="{{ $hadir->id }}" hidden>Isi Hadir untuk baris kosong di halaman ini</button>
            @endif
        </header>
        <p class="muted roster-help">Baris kosong tidak dihitung. Simpan sebelum mencari atau pindah halaman.</p>
        <ul class="roster-list" role="list">
            @foreach($students as $student)
                    @php
                        $entry = $records->get($student->id);
                        $selected = old('statuses.'.$student->id, $entry?->attendance_status_id);
                        $selected = is_scalar($selected) ? (string) $selected : '';
                        $reason = old('reasons.'.$student->id);
                        $statusError = $errors->first('statuses.'.$student->id);
                        $reasonError = $errors->first('reasons.'.$student->id);
                    @endphp
                <li class="roster-row" data-attendance-row>
                    <div class="roster-person">
                        <strong>{{ $student->name }}</strong>
                        <small>{{ $student->student_number }} @unless($student->is_active) · Arsip @endunless</small>
                        @if(!$entry)<span class="badge neutral">Belum dicatat</span>@else<span class="badge">Tersimpan: {{ $entry->status->label }}</span>@endif
                    </div>
                    <div class="roster-status">
                        <label for="status-{{ $student->id }}">Status <span class="visually-hidden">untuk {{ $student->name }}</span></label>
                        <select id="status-{{ $student->id }}" name="statuses[{{ $student->id }}]" data-attendance-status data-saved-status="{{ $entry?->attendance_status_id }}" @required($entry !== null) @if($statusError) aria-invalid="true" aria-describedby="error-status-{{ $student->id }}" @endif>
                            <option value="" @selected($selected === '') @disabled($entry !== null)>Pilih status</option>
                                @foreach($statuses as $status)<option value="{{ $status->id }}" @selected($selected === (string) $status->id)>{{ $status->label }}</option>@endforeach
                                @if($entry && !$entry->status->is_active)<option value="{{ $entry->status->id }}" @selected($selected === (string) $entry->status->id)>{{ $entry->status->label }} (arsip)</option>@endif
                        </select>
                        @if($statusError)<span id="error-status-{{ $student->id }}" class="field-error">{{ $statusError }}</span>@endif
                    </div>
                    @if($entry)
                        <div class="roster-context">
                            <div class="roster-reason" data-attendance-reason @if($reasonError) data-reason-error @endif>
                                <label for="reason-{{ $student->id }}">Alasan jika status diubah</label>
                                <input id="reason-{{ $student->id }}" type="text" name="reasons[{{ $student->id }}]" maxlength="255" value="{{ is_string($reason) ? $reason : '' }}" @if($reasonError) aria-invalid="true" aria-describedby="error-reason-{{ $student->id }}" @endif>
                                @if($reasonError)<span id="error-reason-{{ $student->id }}" class="field-error">{{ $reasonError }}</span>@endif
                            </div>
                            <a class="button secondary" href="{{ route('presensi.history', ['activity'=>$activity, 'date'=>$date, 'student'=>$student, 'q'=>$filters['q'], 'presensi_page'=>$students->currentPage()]) }}">Riwayat</a>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="roster-save actions">
            <p data-attendance-changes role="status" hidden></p>
            <button class="button primary" type="submit">Simpan presensi</button>
        </div>
    </form>
    {{ $students->links() }}
@endif
@endsection
