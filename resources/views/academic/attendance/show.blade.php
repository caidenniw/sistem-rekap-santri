@extends('layouts.app')
@section('title', 'Presensi Kelas '.$class->name.' Jam ke-'.$period)
@section('body-class', 'attendance-page')
@section('content')
<div class="heading-row">
    <header class="page-heading">
        <h1>Kelas {{ $class->name }} · Jam ke-{{ $period }} — {{ $slot['title'] }}</h1>
        <p>{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d/m/Y') }}@if($slot['time_label']) · {{ $slot['time_label'] }}@endif @if($slot['teacher_name']) · {{ $slot['teacher_name'] }}@endif</p>
    </header>
    <a class="button secondary" href="{{ route('presensi-akademik.index', ['date' => $date]) }}">Kembali ke jadwal</a>
</div>
@if($statuses->isEmpty())<p class="notice">Belum ada status kehadiran aktif. Hubungi admin agar status dapat dipilih.</p>@endif
@if($students->isEmpty())
    <p class="panel">Belum ada santri aktif di kelas ini. Hubungi admin untuk mengisi kelas santri di Data Santri.</p>
@else
    <form class="roster-form" method="post" action="{{ route('presensi-akademik.save', ['class' => $class->id, 'date' => $date, 'period' => $period]) }}" aria-labelledby="roster-heading" data-attendance-form>
        @csrf @method('PUT')
        @php
            $submittedRevision = filter_var(old('revision'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        @endphp
        <input type="hidden" name="revision" value="{{ $submittedRevision === false ? ($session?->revision ?? 0) : $submittedRevision }}">
        <header class="roster-heading">
            <div>
                <h2 id="roster-heading">Daftar presensi jam ke-{{ $period }}</h2>
                <p class="muted">Sudah tersimpan: {{ $records->count() }} dari {{ $students->total() }} santri kelas ini. Presensi diisi per jam pelajaran; status jam ini boleh berbeda dari jam sebelumnya.</p>
            </div>
            <span class="actions">
                @if($hadir)
                    <button class="button secondary" type="button" data-fill-attendance="{{ $hadir->id }}" data-fill-all="1" hidden>Semua Hadir</button>
                @endif
                @if($previous && !empty($previousStatuses))
                    <button class="button secondary" type="button" data-copy-previous='@json($previousStatuses)' hidden>Salin dari jam ke-{{ $previous->period_number }}</button>
                @endif
            </span>
        </header>
        <p class="muted roster-help">Pilih status tiap santri, lalu tekan <strong>Simpan presensi</strong>. Santri yang belum dipilih tidak dihitung Alpa. Jika mengubah status yang sudah tersimpan, isi alasan perubahan.</p>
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
                <li class="roster-row" data-attendance-row data-student-id="{{ $student->id }}">
                    <div class="roster-person">
                        <strong>{{ $student->name }}</strong>
                        <small>{{ $student->student_number }} @unless($student->is_active) — Arsip @endunless</small>
                        @if(!$entry)<span class="badge neutral">Belum diisi</span>@else<span class="badge">Tersimpan: {{ $entry->status->label }}</span>@endif
                    </div>
                    @php
                        $options = $statuses->map(fn ($status) => [$status->id, $status->label, $status->code]);
                        if ($entry && ! $entry->status->is_active) {
                            $options->push([$entry->status->id, $entry->status->label.' (arsip)', $entry->status->code]);
                        }
                    @endphp
                    <fieldset class="roster-status" data-attendance-status data-saved-status="{{ $entry?->attendance_status_id }}" @if($statusError) aria-invalid="true" aria-describedby="error-status-{{ $student->id }}" @endif>
                        <legend class="visually-hidden">Status {{ $student->name }}</legend>
                        <input type="hidden" name="statuses[{{ $student->id }}]" value="">
                        <div class="status-pills">
                            @foreach($options as [$id, $label, $code])
                                <label class="pill" data-code="{{ $code }}">
                                    <input type="radio" name="statuses[{{ $student->id }}]" value="{{ $id }}" @checked($selected === (string) $id) @required($entry !== null)>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if($statusError)<span id="error-status-{{ $student->id }}" class="field-error">{{ $statusError }}</span>@endif
                    </fieldset>
                    @if($entry)
                        <div class="roster-context">
                            <div class="roster-reason" data-attendance-reason @if($reasonError) data-reason-error @endif>
                                <label for="reason-{{ $student->id }}">Alasan perubahan (wajib)</label>
                                <input id="reason-{{ $student->id }}" type="text" name="reasons[{{ $student->id }}]" maxlength="255" value="{{ is_string($reason) ? $reason : '' }}" @if($reasonError) aria-invalid="true" aria-describedby="error-reason-{{ $student->id }}" @endif>
                                @if($reasonError)<span id="error-reason-{{ $student->id }}" class="field-error">{{ $reasonError }}</span>@endif
                            </div>
                            <a class="button secondary" href="{{ route('presensi-akademik.history', ['class' => $class->id, 'date' => $date, 'period' => $period, 'student' => $student->id]) }}">Riwayat<span class="visually-hidden"> perubahan {{ $student->name }}</span></a>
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
