@php
    $summaryParts = [];
    $formatDate = fn ($value) => is_string($value) && \Illuminate\Support\Carbon::hasFormat($value, 'Y-m-d')
        ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y')
        : null;
    if ($formatDate($filters['from'] ?? null) && $formatDate($filters['to'] ?? null)) {
        $fromDate = $formatDate($filters['from']);
        $toDate = $formatDate($filters['to']);
        $summaryParts[] = $fromDate === $toDate ? $fromDate : $fromDate.' – '.$toDate;
    }
    if (isset($filters['category']) && is_string($filters['category']) && ($summaryCategory = \App\Enums\ActivityCategory::tryFrom($filters['category']))) {
        $summaryParts[] = 'Bagian: '.$summaryCategory->label();
    }
    if (isset($filters['group']) && is_string($filters['group']) && ($summaryGroup = \App\Enums\ActivityGroup::tryFrom($filters['group']))) {
        $summaryParts[] = 'Jenis kegiatan: '.$summaryGroup->label();
    }
    if (isset($activity) && $activity) {
        $summaryParts[] = 'Kegiatan: '.$activity->name;
    }
    if (isset($student) && $student) {
        $summaryParts[] = 'Santri: '.$student->name;
    }
@endphp
<summary class="filter-summary">
    <strong>Filter laporan</strong>
    @if($summaryParts !== [])<span>{{ implode(' · ', $summaryParts) }}</span>@endif
</summary>
