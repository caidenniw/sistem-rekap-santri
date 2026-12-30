@extends('layouts.app')
@section('title', 'Kalender Akademik')
@section('content')
<header class="page-heading">
    <h1>{{ $day->calendar_date->translatedFormat('l, d F Y') }}</h1>
    <p><span class="badge {{ $day->type->value === 'holiday' ? 'warn' : '' }}">{{ $day->type->label() }}</span>
    @if($day->note) {{ $day->note }} @endif</p>
</header>
@if($day->type->value === 'holiday')
    <p class="panel">Tanggal ini libur: tidak ada sesi pelajaran dan tidak ada presensi yang perlu diisi.</p>
@elseif($day->type->value === 'normal')
    <p class="panel">Tanggal ini normal: mengikuti jadwal mingguan biasa.</p>
@else
    <section class="panel" aria-labelledby="sesi-title">
        <h2 id="sesi-title">Sesi khusus per kelas</h2>
        <p class="muted">Sesi di bawah menimpa jadwal dasar pada jam yang sama. Centang "Sesi ditiadakan" untuk menghapus satu jam; jam yang ditiadakan tidak dihitung Alpa.</p>
        @if($sessions->isEmpty())
            <p class="muted">Belum ada sesi khusus; semua kelas mengikuti jadwal dasar.</p>
        @else
            <ul class="today-list" role="list">
                @foreach($sessions as $session)
                    <li>
                        <div>
                            <strong>Kelas {{ $session->schoolClass->name }} · jam ke-{{ $session->period_number }}</strong>
                            <span class="muted">{{ $session->is_cancelled ? 'Sesi ditiadakan' : ($session->custom_label ?: $session->subject?->name).($session->teacher ? ' — '.$session->teacher->name : '') }}</span>
                        </div>
                        <span class="badge {{ $session->is_cancelled ? 'warn' : '' }}">{{ $session->is_cancelled ? 'Ditiadakan' : 'Sesi khusus' }}</span>
                        <form method="post" action="{{ route('kalender-akademik.sessions.destroy', [$day, $session]) }}" data-confirm="Hapus sesi khusus ini?" data-confirm-action="Hapus">
                            @csrf @method('DELETE')
                            <button class="button quiet" type="submit">Hapus</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    <form method="post" action="{{ route('kalender-akademik.sessions.store', $day) }}" class="panel form-panel">
        @csrf
        <h2>Tambah / ubah sesi khusus</h2>
        <x-field name="class_id" label="Kelas" type="select" required>
            <option value="">Pilih kelas</option>
            @foreach($classes as $classOption)
                <option value="{{ $classOption->id }}" @selected((string) old('class_id') === (string) $classOption->id)>Kelas {{ $classOption->name }}</option>
            @endforeach
        </x-field>
        <x-field name="period_number" label="Jam ke-" type="number" min="1" max="20" required />
        <x-field name="subject_id" label="Mata pelajaran" type="select">
            <option value="">— bukan mata pelajaran —</option>
            @foreach($subjects as $subject)
                <option value="{{ $subject->id }}" @selected((string) old('subject_id') === (string) $subject->id)>{{ $subject->name }} ({{ $subject->code }})</option>
            @endforeach
        </x-field>
        <x-field name="custom_label" label="Atau nama kegiatan bebas" maxlength="120" hint="Contoh: Class Meeting, Upacara, Ujian. Tetap diabsen per kelas." />
        <x-field name="teacher_id" label="Guru (opsional)" type="select">
            <option value="">Belum ditentukan</option>
            @foreach($teachers as $teacher)
                <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>{{ $teacher->name }}</option>
            @endforeach
        </x-field>
        <x-field name="starts_at" label="Jam mulai (opsional)" type="time" hint="Kosongkan untuk mengikuti jam pelajaran biasa." />
        <x-field name="ends_at" label="Jam selesai (opsional)" type="time" />
        <label class="choice">
            <input type="checkbox" name="is_cancelled" value="1" @checked(old('is_cancelled'))>
            <span><strong>Sesi ditiadakan</strong><small>Jam ini tidak ada pelajaran dan tidak dihitung Alpa.</small></span>
        </label>
        <div class="actions"><button class="button primary" type="submit">Simpan sesi khusus</button><a class="button secondary" href="{{ route('kalender-akademik.index') }}">Kembali</a></div>
    </form>
@endif
@endsection
