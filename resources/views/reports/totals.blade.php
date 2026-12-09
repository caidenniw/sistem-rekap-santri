<section class="panel" aria-labelledby="total-title">
    <h2 id="total-title">{{ $count }} catatan presensi</h2>
    <div class="total-grid">
        @foreach($categories ?? $groupOptions as $group)
            @continue(isset($filters['category']) && $filters['category'] !== $group->value)
            @php($selected = $totals->get($group->value))
            <div class="total-group"><h3>{{ $group->label() }}</h3><p>{{ $selected?->sum('total') ?? 0 }} catatan</p>
                @if($selected)<ul>@foreach($selected as $item)<li>{{ $item->label }} ({{ $item->code }}): {{ $item->total }}</li>@endforeach</ul>@endif
            </div>
        @endforeach
    </div>
    @unless($count)<p>Tidak ada presensi tercatat pada periode ini.</p>@endunless
</section>
