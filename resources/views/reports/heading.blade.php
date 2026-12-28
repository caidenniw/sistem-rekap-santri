@php($printHeading = $printHeading ?? false)
<div class="report-heading">
    @if($printHeading)<h2>{{ $reportTitle ?? 'Rekap Kehadiran' }}</h2>@endif
    <p>Periode {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d/m/Y') }}</p>
    <p>Bagian: {{ isset($filters['category']) && is_string($filters['category']) && ($headingCategory = \App\Enums\ActivityCategory::tryFrom($filters['category'])) ? $headingCategory->label() : (count($categories) === 1 ? $categories[0]->label() : 'Semua bagian') }} · Jenis kegiatan: {{ isset($filters['group']) && is_string($filters['group']) && ($headingGroup = \App\Enums\ActivityGroup::tryFrom($filters['group'])) ? $headingGroup->label() : 'Semua jenis kegiatan' }} · Kegiatan: {{ $activity?->name ?? 'Semua kegiatan' }}</p>
    @if($student)<p>Santri: <strong>{{ $student->name }}</strong> ({{ $student->student_number }})</p>@endif
</div>
