<div class="report-heading">
    <h2>{{ $reportTitle ?? ($student ? 'Rekap per santri' : 'Rekap per kegiatan') }}</h2>
    <p>Periode {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d/m/Y') }}</p>
    <p>Petugas: {{ isset($filters['category']) ? \App\Enums\ActivityCategory::from($filters['category'])->label() : (count($categories) === 1 ? $categories[0]->label() : 'Semua petugas') }} · Jenis: {{ isset($filters['group']) ? \App\Enums\ActivityGroup::from($filters['group'])->label() : 'Semua jenis' }} · Kegiatan: {{ $activity?->name ?? 'Semua kegiatan' }}</p>
    @if($student)<p>Santri: <strong>{{ $student->name }}</strong> ({{ $student->student_number }})</p>@endif
</div>
