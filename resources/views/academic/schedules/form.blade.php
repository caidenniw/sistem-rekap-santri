@extends('layouts.app')
@section('title', 'Jadwal Pelajaran')
@section('content')
<header class="page-heading"><h1>{{ $record ? 'Ubah jadwal jam ke-'.$record->period_number : 'Tambah jadwal' }}</h1><p>Bidang bertanda * wajib diisi.</p></header>
<form method="post" action="{{ $record ? route('jadwal.update', $record) : route('jadwal.store') }}" class="panel form-panel">
    @csrf @if($record)@method('PATCH')@endif
    @if($record)
        <dl class="facts">
            <div><dt>Kelas</dt><dd>{{ $record->schoolClass->name }}</dd></div>
            <div><dt>Hari / jam</dt><dd>{{ $record->weekday->label() }} · jam ke-{{ $record->period_number }}</dd></div>
        </dl>
    @else
        @php($selectedClasses = array_map('intval', (array) old('class_ids', $classId ? [$classId] : [])))
        <fieldset class="field role-choice" @error('class_ids') aria-invalid="true" aria-describedby="class_ids-help" @enderror>
            <legend>Kelas <span aria-hidden="true">*</span></legend>
            <p class="muted small-note">Centang lebih dari satu jika kelasnya digabung. Guru akan mengisi presensi kelas gabungan dalam satu lembar.</p>
            @foreach($classes as $classOption)
                <label class="choice">
                    <input type="checkbox" name="class_ids[]" value="{{ $classOption->id }}" @checked(in_array($classOption->id, $selectedClasses, true))>
                    <span><strong>Kelas {{ $classOption->name }}</strong></span>
                </label>
            @endforeach
            @error('class_ids')<span class="field-error" id="class_ids-help">{{ $message }}</span>@enderror
        </fieldset>
        <x-field name="weekday" label="Hari" type="select" required>
            @foreach(App\Enums\Weekday::cases() as $day)
                <option value="{{ $day->value }}" @selected((int) old('weekday', $weekday) === $day->value)>{{ $day->label() }}</option>
            @endforeach
        </x-field>
        <x-field name="period_from" label="Dari jam ke-" type="number" min="1" max="20" hint="Mata pelajaran 2 jam misalnya diisi dari jam ke-1 sampai ke-2." required />
        <x-field name="period_to" label="Sampai jam ke-" type="number" min="1" max="20" required />
    @endif
    <x-field name="subject_id" label="Mata pelajaran" type="select" required>
        <option value="">Pilih mata pelajaran</option>
        @foreach($subjects as $subject)
            <option value="{{ $subject->id }}" @selected((int) old('subject_id', $record?->subject_id) === $subject->id)>{{ $subject->name }} ({{ $subject->code }})</option>
        @endforeach
    </x-field>
    <x-field name="teacher_id" label="Guru (opsional)" type="select">
        <option value="">Belum ditentukan</option>
        @foreach($teachers as $teacher)
            <option value="{{ $teacher->id }}" @selected((int) old('teacher_id', $record?->teacher_id) === $teacher->id)>{{ $teacher->name }}</option>
        @endforeach
    </x-field>
    <div class="actions"><button class="button primary" type="submit">{{ $record ? 'Simpan perubahan' : 'Simpan jadwal' }}</button><a class="button secondary" href="{{ route('jadwal.index') }}">Batal</a></div>
</form>
@endsection
