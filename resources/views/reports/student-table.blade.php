<div class="table-wrap" tabindex="0" role="region" aria-labelledby="student-caption">
    <table><caption id="student-caption">Matriks kehadiran per santri</caption>
        <thead><tr><th scope="col">Santri</th><th scope="col">Kode</th>@foreach($statuses as $status)<th scope="col">{{ $status->label }}</th>@endforeach<th scope="col">Total</th><th scope="col">Aksi</th></tr></thead>
        <tbody>@foreach($students as $student)
            @php($items = $counts->get($student->id, collect()))
            @php($detailUrl = route('rekap.santri', array_replace(\Illuminate\Support\Arr::except($filters, 'student_id'), ['student' => $student->id])))
            <tr>
                <th scope="row"><a href="{{ $detailUrl }}">{{ $student->name }}</a>@unless($student->is_active) <span class="badge neutral">Arsip</span>@endunless</th>
                <td>{{ $student->student_number }}</td>
                @foreach($statuses as $status)<td>{{ $items->firstWhere('code', $status->code)?->total ?? 0 }}</td>@endforeach
                <td><strong>{{ $items->sum('total') }}</strong></td>
                <td><a class="button secondary" href="{{ $detailUrl }}">Detail</a></td>
            </tr>
        @endforeach</tbody>
    </table>
</div>
