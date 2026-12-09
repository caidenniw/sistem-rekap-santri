<summary class="filter-summary">
    <strong>Filter laporan</strong>
    @if(isset($rows))
        <span>{{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d/m/Y') }}</span>
    @endif
</summary>
