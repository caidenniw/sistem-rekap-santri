@if($count)
<div class="table-wrap" tabindex="0" role="region" aria-labelledby="report-caption">
    <table><caption id="report-caption">Rincian per kegiatan</caption>
        <thead><tr><th scope="col">Kegiatan</th><th scope="col">Jenis</th><th scope="col">Petugas</th><th scope="col">Jumlah catatan</th><th scope="col">Rincian status</th></tr></thead>
        <tbody>@foreach($rows as $row)<tr>
            <th scope="row">{{ $row->name }}</th>
            <td>{{ App\Enums\ActivityGroup::from($row->group)->label() }}</td>
            <td>{{ App\Enums\ActivityCategory::from($row->category)->label() }}</td>
            <td>{{ $row->total }}</td>
            <td>@foreach($byActivity->get($row->id, []) as $item)<div>{{ $item->label }} ({{ $item->code }}): {{ $item->total }}</div>@endforeach</td>
        </tr>@endforeach</tbody>
    </table>
</div>
@endif
