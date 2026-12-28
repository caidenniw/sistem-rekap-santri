<div class="table-wrap" tabindex="0" role="region" aria-labelledby="matrix-caption">
    <table><caption id="matrix-caption">Jumlah kehadiran per kegiatan dan status</caption>
        <thead><tr><th scope="col">Kegiatan</th><th scope="col">Jenis kegiatan</th><th scope="col">Bagian</th>@foreach($statuses as $status)<th scope="col">{{ $status->label }}</th>@endforeach<th scope="col">Total</th></tr></thead>
        <tbody>@foreach($matrixActivities as $activity)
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
