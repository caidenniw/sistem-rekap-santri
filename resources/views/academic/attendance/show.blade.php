@extends('layouts.app')
@section('title', 'Presensi Kelas '.$block['class_label'].' '.$block['period_label'])
@section('body-class', 'attendance-page')
@section('content')
@php
    $first = $block['entries']->first();
    $url = ['class' => $first['class']->id, 'date' => $date, 'period' => $block['from']];
    $many = count($block['periods']) > 1;
    $hadir = $statuses->firstWhere('code', 'HADIR');
    $total = $groups->sum(fn ($group) => $group['rows']->count());
@endphp
<div class="heading-row">
    <header class="page-heading">
        <h1>{{ $block['title'] }} · Kelas {{ $block['class_label'] }}</h1>
        <p>{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d/m/Y') }} · {{ $block['period_label'] }}@if($block['time_label']) ({{ $block['time_label'] }})@endif @if($block['teacher_name']) · {{ $block['teacher_name'] }}@endif</p>
    </header>
    <a class="button secondary" href="{{ route('presensi-akademik.index', ['date' => $date]) }}">Kembali ke jadwal</a>
</div>
@if($statuses->isEmpty())<p class="notice">Belum ada status kehadiran aktif. Hubungi admin agar status dapat dipilih.</p>@endif
@if($total === 0)
    <p class="panel">Belum ada santri aktif di kelas ini. Hubungi admin untuk mengisi kelas santri di Data Santri.</p>
@else
    <form class="roster-form" method="post" action="{{ route('presensi-akademik.save', $url) }}" aria-labelledby="roster-heading" data-sheet-form>
        @csrf @method('PUT')
        @foreach($block['entries'] as $key => $entry)
            <input type="hidden" name="revisions[{{ $key }}]" value="{{ old('revisions.'.$key, $entry['session']?->revision ?? 0) }}">
        @endforeach
        <input type="hidden" name="base" value="{{ old('base', $base->toJson()) }}">
        <header class="roster-heading">
            <div>
                <h2 id="roster-heading">Daftar presensi</h2>
                <p class="muted">{{ $total }} santri{{ $many ? ', '.count($block['periods']).' jam pelajaran' : '' }}. Tersimpan {{ $block['filled'] }} dari {{ $block['expected'] }} isian.</p>
            </div>
            <span class="actions">
                @if($hadir)
                    <button class="button secondary" type="button" data-fill-empty="{{ $hadir->id }}" hidden>Semua Hadir (yang belum diisi)</button>
                @endif
                @if($previousPeriod)
                    <button class="button secondary" type="button" data-copy-previous hidden>Salin dari jam ke-{{ $previousPeriod }}</button>
                @endif
            </span>
        </header>
        <p class="muted roster-help">Tekan <strong>Semua Hadir</strong>, lalu ubah santri yang tidak hadir.@if($many) Jika santri keluar di tengah pelajaran, ubah hanya jam yang ditinggalkannya.@endif Isian kosong tidak dihitung Alpa.</p>
        @foreach($groups as $group)
            @continue($group['rows']->isEmpty())
            @if($groups->count() > 1)<h3 class="sheet-class">Kelas {{ $group['class']->name }} <span class="muted">{{ $group['rows']->count() }} santri</span></h3>@endif
            <ul class="roster-list" role="list">
                @foreach($group['rows'] as $row)
                    @php
                        $student = $row['student'];
                        $rowId = $group['class']->id.'-'.$student->id;
                        $reasonKey = $group['class']->id.'.'.$student->id;
                        $reason = old('reasons.'.$reasonKey);
                        $reasonError = $errors->first('reasons.'.$reasonKey);
                        $saved = $row['cells']->filter(fn ($cell) => $cell['record']);
                    @endphp
                    <li class="roster-row sheet-row" data-sheet-row data-previous="{{ $row['previous'] }}">
                        <div class="roster-person">
                            <strong>{{ $student->name }}</strong>
                            <small>{{ $student->student_number }}@unless($row['member']) — sudah pindah kelas atau diarsipkan @endunless</small>
                            @if($row['earlier']->isNotEmpty())
                                <small>Jam sebelumnya: @foreach($row['earlier'] as $item)<span @class(['earlier', 'absent' => $item['status']->code !== 'HADIR'])>{{ $item['period'] }} {{ $item['status']->label }}</span>@if(! $loop->last), @endif @endforeach</small>
                            @endif
                        </div>
                        <div class="sheet-status">
                            @if($many && $row['member'])
                                <div class="sheet-quick" role="group" aria-label="Isi semua jam untuk {{ $student->name }}" data-quick hidden>
                                    <span class="muted">Semua jam:</span>
                                    @foreach($statuses as $status)
                                        <button class="quick" type="button" data-fill-row="{{ $status->id }}">{{ $status->label }}</button>
                                    @endforeach
                                </div>
                            @endif
                            <div class="sheet-cells">
                                @foreach($row['cells'] as $period => $cell)
                                    @continue(! $row['member'] && ! $cell['record'])
                                    @php
                                        $field = $cell['key'].'.'.$student->id;
                                        $selected = old('statuses.'.$field, $cell['record']?->attendance_status_id);
                                        $selected = is_scalar($selected) ? (string) $selected : '';
                                        $cellError = $errors->first('statuses.'.$field);
                                    @endphp
                                    <label class="sheet-cell">
                                        <span>Jam {{ $period }}<span class="visually-hidden">, {{ $student->name }}</span></span>
                                        <select name="statuses[{{ $cell['key'] }}][{{ $student->id }}]" data-saved="{{ $cell['record']?->attendance_status_id }}" @required($cell['record'] !== null) @if($cellError) aria-invalid="true" aria-describedby="error-{{ $cell['key'] }}-{{ $student->id }}" @endif>
                                            @if(! $cell['record'])<option value="">Belum diisi</option>@endif
                                            @foreach($statuses as $status)
                                                <option value="{{ $status->id }}" data-code="{{ $status->code }}" @selected($selected === (string) $status->id)>{{ $status->label }}</option>
                                            @endforeach
                                            @if($cell['record'] && ! $cell['record']->status->is_active)
                                                <option value="{{ $cell['record']->attendance_status_id }}" data-code="{{ $cell['record']->status->code }}" @selected($selected === (string) $cell['record']->attendance_status_id)>{{ $cell['record']->status->label }} (arsip)</option>
                                            @endif
                                        </select>
                                        @if($cellError)<span id="error-{{ $cell['key'] }}-{{ $student->id }}" class="field-error">{{ $cellError }}</span>@endif
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @if($saved->isNotEmpty())
                            <div class="roster-context">
                                <div class="roster-reason" data-sheet-reason @if($reasonError) data-reason-error @endif>
                                    <label for="reason-{{ $rowId }}">Alasan perubahan (wajib)</label>
                                    <input id="reason-{{ $rowId }}" type="text" name="reasons[{{ $group['class']->id }}][{{ $student->id }}]" maxlength="255" value="{{ is_string($reason) ? $reason : '' }}" @if($reasonError) aria-invalid="true" aria-describedby="error-reason-{{ $rowId }}" @endif>
                                    @if($reasonError)<span id="error-reason-{{ $rowId }}" class="field-error">{{ $reasonError }}</span>@endif
                                </div>
                                <small class="sheet-history">Riwayat:
                                    @foreach($saved as $period => $cell)
                                        <a href="{{ route('presensi-akademik.history', ['class' => $group['class']->id, 'date' => $date, 'period' => $period, 'student' => $student->id]) }}">jam {{ $period }}<span class="visually-hidden"> {{ $student->name }}</span></a>
                                    @endforeach
                                </small>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endforeach
        <div class="roster-save actions">
            <p data-attendance-changes role="status" hidden></p>
            <button class="button primary" type="submit">Simpan presensi</button>
        </div>
    </form>
@endif
@endsection
