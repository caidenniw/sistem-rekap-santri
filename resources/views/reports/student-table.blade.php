@php($showActions = $showActions ?? true)
<div class="table-wrap" tabindex="0" role="region" aria-labelledby="student-caption">
    <table><caption id="student-caption">Jumlah kehadiran per santri</caption>
        <thead><tr><th scope="col">Santri</th><th scope="col">Kode</th>@foreach($statuses as $status)<th scope="col">{{ $status->label }}</th>@endforeach<th scope="col">Total</th>@if($showActions)<th scope="col">Aksi</th>@endif</tr></thead>
        <tbody>@foreach($students as $student)
            @php($items = $counts->get($student->id, collect()))
            @php($detailUrl = route('rekap.santri', array_replace(\Illuminate\Support\Arr::except($filters, 'student_id'), ['student' => $student->id])))
            <tr>
                <th scope="row"><a class="table-link" href="{{ $detailUrl }}">{{ $student->name }}</a>@unless($student->is_active) <span class="badge neutral">Arsip</span>@endunless</th>
                <td>{{ $student->student_number }}</td>
                @foreach($statuses as $status)<td>{{ $items->firstWhere('code', $status->code)?->total ?? 0 }}</td>@endforeach
                <td><strong>{{ $items->sum('total') }}</strong></td>
                @if($showActions)<td><a class="button secondary" href="{{ $detailUrl }}" aria-label="Lihat detail {{ $student->name }}">Detail</a></td>@endif
            </tr>
        @endforeach</tbody>
    </table>
</div>
