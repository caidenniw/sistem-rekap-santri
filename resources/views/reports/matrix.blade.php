<div class="table-wrap" tabindex="0" role="region" aria-labelledby="matrix-caption">
    <table><caption id="matrix-caption">Matriks kehadiran per kegiatan</caption>
        <thead><tr><th scope="col">Kegiatan</th><th scope="col">Jenis</th><th scope="col">Petugas</th>@foreach($statuses as $status)<th scope="col">{{ $status->label }}</th>@endforeach<th scope="col">Total</th></tr></thead>
        <tbody>@foreach($activities as $activity)
            @php($items = $counts->get($activity->id, collect()))
            <tr>
                <th scope="row">{{ $activity->name }}</th>
                <td>{{ $activity->group->label() }}</td>
                <td>{{ $activity->category->label() }}</td>
                @foreach($statuses as $status)<td>{{ $items->firstWhere('code', $status->code)?->total ?? 0 }}</td>@endforeach
                <td><strong>{{ $items->sum('total') }}</strong></td>
            </tr>
        @endforeach</tbody>
    </table>
</div>
