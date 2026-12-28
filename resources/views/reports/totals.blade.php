<section class="panel" aria-labelledby="total-title">
    <h2 id="total-title">{{ $count }} data kehadiran</h2>
    <div class="total-grid">
        @foreach($categories ?? $groupOptions as $group)
            @continue(isset($filters['category']) && $filters['category'] !== $group->value)
            @php($selected = $totals->get($group->value))
            <div class="total-group"><h3>{{ $group->label() }}</h3><p>{{ $selected?->sum('total') ?? 0 }} data</p>
                @if($selected)<ul>@foreach($selected as $item)<li>{{ $item->label }}: {{ $item->total }}</li>@endforeach</ul>@endif
            </div>
        @endforeach
    </div>
    @unless($count)<p class="muted">Belum ada presensi yang tercatat pada periode ini.</p>@endunless
</section>
