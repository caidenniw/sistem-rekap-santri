@php
    $tabFilters = \Illuminate\Support\Arr::except($filters ?? [], 'student_id');
    $tabQuery = isset($q) && $q !== '' ? ['q' => $q] : [];
@endphp
<nav class="report-tabs no-print" aria-label="Jenis rekap">
    <a href="{{ route('rekap.index', $tabFilters) }}" @if(($active ?? '') === 'periode') aria-current="page" @endif>Rekap Kehadiran</a>
    <a href="{{ route('rekap.kegiatan', $tabFilters) }}" @if(($active ?? '') === 'kegiatan') aria-current="page" @endif>Rekap per Kegiatan</a>
    <a href="{{ route('rekap.students', $tabFilters + $tabQuery) }}" @if(($active ?? '') === 'santri') aria-current="page" @endif>Rekap per Santri</a>
</nav>
