@if($count)
<div class="table-wrap" tabindex="0" role="region" aria-labelledby="details-caption">
    <table><caption id="details-caption">Riwayat kehadiran per tanggal</caption>
        <thead><tr><th scope="col">Tanggal</th><th scope="col">Jenis kegiatan</th><th scope="col">Kegiatan</th><th scope="col">Status</th></tr></thead>
        <tbody>@foreach($rows as $row)<tr>
            <th scope="row">{{ \Illuminate\Support\Carbon::parse($row->attendance_date)->format('d/m/Y') }}</th>
            <td>{{ App\Enums\ActivityGroup::from($row->group)->label() }}</td>
            <td>{{ $row->activity }}</td><td><span class="badge">{{ $row->status_label }}</span></td>
        </tr>@endforeach</tbody>
    </table>
</div>
@endif
